<?php

namespace DayTidy\Application;

use DayTidy\Application\Configuration\Actor;
use DayTidy\Application\Configuration\Change;
use DayTidy\Application\Configuration\Command;
use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\OfferingChanges;
use DayTidy\Application\Configuration\PlanState;
use DayTidy\Application\Configuration\WriteAccess;
use DayTidy\Calendar\TokenService;
use DayTidy\Application\Configuration\ResourceChanges;
use DayTidy\Application\Configuration\Transaction;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Booking\CapacityLocks;
use DayTidy\Db;
use DayTidy\Posts\Offering;
use DayTidy\Resources\Repository;
use Throwable;

/** First-party application service. No network registration or delegated write authority. */
final class ConfigurationCommands
{
    public const TERM_TABLES = ['terms', 'term_taxonomy', 'term_relationships', 'termmeta'];

    public static function touchesTerms(Command $command): bool
    {
        return $command->kind() === 'offering' && (array_key_exists('taxonomies', $command->values())
            || array_key_exists('term_definitions', $command->values()));
    }

    private Db $db;
    private Transaction $transaction;
    private ConfigurationQueries $queries;
    private ResourceChanges $resources;
    private OfferingChanges $offerings;

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?? new Db();
        $this->transaction = new Transaction($this->db);
        $this->queries = new ConfigurationQueries($this->db);
        $this->resources = new ResourceChanges($this->db, $this->transaction);
        $this->offerings = new OfferingChanges($this->db, $this->transaction);
    }

    public function prepare(Command $command): Change
    {
        try
        {
            $actor = Actor::current();
            return new Change($this->plan($actor, $command)['change']);
        }
        catch (ServiceError $error) { throw $error; }
        catch (Throwable $error) { throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE); }
    }

    public function apply(Command $command, string $fingerprint): Change
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $fingerprint)) Input::invalid('fingerprint');
        $actor = Actor::current();
        try
        {
            $result = (new WriteLock($this->db))->run(function () use ($actor, $command, $fingerprint): array
            {
                return $this->applyLocked($actor, $command, $fingerprint);
            });
        }
        catch (ServiceError $error) { throw $error; }
        catch (Throwable $error) { throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE); }

        return new Change($result);
    }

    /** @return array<mixed> */
    private function applyLocked(WriteAccess $actor, Command $command, string $fingerprint): array
    {
        $isResource = $command->kind() === 'resource';
        $id = $command->id();
        $locks = new CapacityLocks($this->db);
        if ($id && !($isResource ? $locks->acquireResources([$id]) : $locks->acquireOffering($id)))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        $calendar = $isResource && $command->id() && array_key_exists('wp_user_id', $command->values());
        try
        {
            $tables = $isResource ? [Repository::RESOURCES_TABLE, Repository::AVAILABILITY_TABLE, Repository::EXCEPTIONS_TABLE]
                : ['posts', 'postmeta', 'daytidy_sessions'];
            if ($calendar) $tables[] = 'options';
            if (!$isResource && self::touchesTerms($command)) $tables = array_merge($tables, self::TERM_TABLES);
            return $this->transaction->run($tables, function (callable $trackPost, callable $trackTerm) use ($actor, $command, $fingerprint): array
            {
                $plan = $this->inspect($actor, $command, true);
                if (!hash_equals($plan['change']['fingerprint'], $fingerprint))
                    Input::invalid('fingerprint', 'stale_revision');

                return $this->write($actor, $command, $plan, $trackPost, $trackTerm);
            });
        }
        finally
        {
            if ($calendar) (new TokenService())->clearResourceVersionCache($command->id());
            $locks->release();
        }
    }

    /**
     * Reuse the canonical application decisions for the delegated plan.
     * @return array<mixed>
     */
    public function inspect(WriteAccess $actor, Command $command, bool $locked = false, ?PlanState $state = null): array
    {
        if ($locked && $command->kind() === 'offering' && $command->id()) $this->lockDraft($actor, $command->id());
        return $this->plan($actor, $command, $locked, $state);
    }

    /**
     * The caller owns configuration coordination and the transaction.
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function write(WriteAccess $actor, Command $command, array $plan, callable $trackPost, callable $trackTerm, ?callable $afterWrite = null): array
    {
        $isResource = $command->kind() === 'resource';
        $result = $isResource ? ['id' => $this->resources->save($actor, $command, $plan)]
            : $this->offerings->save($command, $plan, $trackPost, $actor, $trackTerm);
        $written = $result['id'];
        $termIds = $result['term_ids'] ?? [];
        if (!$command->id()) $actor->created($command->kind(), $written);

        if ($afterWrite) $afterWrite($written);
        if (!$isResource)
        {
            $this->lockDraft($actor, $written);
            $this->offerings->verify($written, $plan, $result['taxonomy_state']);
        }

        $actor->assertConfigurationRead();
        $projection = $this->projection($actor, $command, $written);
        $result = $plan['change'];
        $result['id'] = $written;
        if ($termIds) $result['term_ids'] = $termIds;
        $result['state'] = 'applied';
        $result['projection'] = $projection->projection();
        $result['revision'] = $projection->revisionId();
        if ($isResource) $result['after'] = $this->resources->savedState($written, $actor);
        return $result;
    }

    /** @return array<mixed> */
    private function plan(WriteAccess $actor, Command $command, bool $locked = false, ?PlanState $state = null): array
    {
        $actor->assertConfigurationRead();
        $id = $command->id();
        $isResource = $command->kind() === 'resource';
        $projection = $id ? (($state && !$isResource ? $state->projection($id) : null) ?? $this->projection($actor, $command, $id)) : null;
        if ($projection && !hash_equals($projection->revisionId(), $command->revision()))
            Input::invalid('revision', 'stale_revision');

        $plan = $isResource ? $this->resources->plan($actor, $command, $locked, $state)
            : $this->offerings->plan($actor, $command, $projection, $state);
        $actor->assertConfigurationRead();
        $change = [
            'schema_version' => '1.0', 'blog_id' => $actor->blogId(), 'kind' => $command->kind(),
            'alias' => $command->alias(), 'id' => $id, 'state' => 'prepared', 'revision' => $command->revision(),
            'before' => $plan['before'], 'after' => $plan['after'], 'warnings' => $plan['warnings'],
            'affected_published_offering_ids' => $plan['published'], 'option_ids' => $plan['aliases'] ?? [],
        ];
        // Bind private dependencies to an existing server-side credential. wp_salt() can
        // generate and write fallback secrets on older installations during a preview.
        $change['fingerprint'] = hash_hmac('sha256', ConfigurationProjection::revision([
            $change, $actor->userId(), $plan['dependencies'], hash('sha256', serialize($plan['payload'])),
        ]), $this->fingerprintKey($actor));
        $plan['change'] = $change;
        return $plan;
    }

    private function fingerprintKey(WriteAccess $actor): string
    {
        $key = defined('AUTH_KEY') ? (string) AUTH_KEY : '';
        if ($key === 'put your unique phrase here') $key = '';
        $user = get_user_by('id', $actor->userId());
        $credential = $user ? (string) $user->user_pass : '';
        if ($key === '' && $credential === '') throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return hash('sha256', $key . "\0" . $credential, true);
    }

    private function projection(WriteAccess $actor, Command $command, int $id): ConfigurationProjection
    {
        return $command->kind() === 'resource' ? $this->queries->resource($actor, $id)
            : $this->queries->offering($actor, $id);
    }

    private function lockDraft(WriteAccess $actor, int $id): void
    {
        $post = $this->db->getRow($this->db->prepare(
            'SELECT post_type,post_status FROM `#__posts` WHERE ID=%d FOR UPDATE', $id
        ), ARRAY_A);
        $this->transaction->check();
        if (!$post || $post['post_type'] !== Offering::PT) throw new ServiceError(ServiceError::NOT_FOUND);
        wp_cache_delete($id, 'posts');
        wp_cache_delete($id, 'post_meta');
        $actor->assertConfigurationRead();
        if (!$actor->offeringAllowed($id)) throw new ServiceError(ServiceError::NOT_FOUND);
        if ($post['post_status'] !== 'draft') Input::invalid('offering', ServiceError::INVALID_STATE);
    }
}
