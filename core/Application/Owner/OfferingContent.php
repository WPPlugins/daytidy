<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\CheckedOffering;
use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\OfferingDetails;
use DayTidy\Application\Configuration\OfferingTaxonomies;
use DayTidy\Application\Configuration\Transaction;
use DayTidy\Application\Configuration\WriteAccess;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Db;
use DayTidy\Posts\Offering;

final class OfferingContent
{
    private WriteAccess $actor;
    public function __construct(WriteAccess $actor) { $this->actor = $actor; }
    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    public function inspect(string $ability, array $input): array
    {
        $id = $input['offering_id'];
        $post = get_post($id);
        if (!$post || $post->post_type !== Offering::PT || !$this->actor->offeringAllowed($id)) throw new ServiceError('not_found');
        if (!in_array($post->post_status, ['draft', 'publish'], true)) throw new ServiceError('invalid_state');
        $plan = ['id' => $id, 'status' => $post->post_status, 'revision' => EditorRevision::offering($id),
            'before' => [], 'after' => [], 'payload' => [], 'taxonomies' => null,
            'invariants' => $this->invariants($id),
            'post_revision' => hash('sha256', serialize([$post->post_title, $post->post_content, get_post_meta($id, '_thumbnail_id', true)]))];
        if ($ability === 'set-offering-terms')
        {
            $plan['taxonomies'] = OfferingTaxonomies::plan($id, $input['taxonomies'], $input['term_definitions'] ?? []);
            if (!$plan['taxonomies']['assignments']) throw new ServiceError('missing_fields');
            [$before, $after, $definitions] = OfferingTaxonomies::preview($plan['taxonomies']);
            $plan['before'] = ['taxonomies' => $before];
            $plan['after'] = ['taxonomies' => $after, 'term_definitions' => $definitions];
        }
        else
        {
            $values = Input::object($input['values'], ['title', 'content', 'featured_image'], 'values');
            if (!$values) Input::invalid('values');
            if (array_key_exists('title', $values))
            {
                $plan['before']['title'] = $post->post_title;
                $plan['after']['title'] = $plan['payload']['title'] = Input::name($values['title'], 'title');
            }

            if (array_key_exists('content', $values))
            {
                $plan['before']['content'] = OfferingDetails::contentView($post->post_content);
                $plan['after']['content'] = $plan['payload']['content'] = OfferingDetails::content($values['content']);
            }

            if (array_key_exists('featured_image', $values))
            {
                $plan['before']['featured_image'] = OfferingDetails::thumbnail((int) get_post_meta($id, '_thumbnail_id', true));
                $plan['payload']['featured_image'] = OfferingDetails::intentImage($values['featured_image']);
                $plan['after']['featured_image'] = OfferingDetails::thumbnail($plan['payload']['featured_image']);
            }
        }

        return $plan;
    }
    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function write(array $plan, Transaction $transaction, callable $trackPost, callable $trackTerm): array
    {
        $id = $plan['id'];
        $payload = $plan['payload'];
        $trackPost($id);
        if (array_key_exists('title', $payload) || array_key_exists('content', $payload))
            (new Offering())->writeConfigurationContent($id, $payload['title'] ?? null, $payload['content'] ?? null, $this->actor);
        if (array_key_exists('featured_image', $payload)) OfferingDetails::setThumbnail($id, $payload['featured_image'], $transaction);
        if ($plan['taxonomies'])
        {
            $terms = OfferingTaxonomies::save(new CheckedOffering($id, Config::general()), $plan['taxonomies'], $transaction, $trackTerm, $this->actor, true);
            OfferingTaxonomies::verify($id, $terms['expected']);
        }

        if (get_post_status($id) !== $plan['status'] || $this->invariants($id) !== $plan['invariants'])
            throw new ServiceError('configuration_conflict');
        EditorRevision::advanceOffering($id);
        $transaction->assertBoundary();
        $transaction->check();
        $post = get_post($id);
        return ['offering_id' => $id, 'publication_state' => $post->post_status, 'title' => $post->post_title,
            'content' => OfferingDetails::contentView($post->post_content),
            'featured_image' => OfferingDetails::thumbnail((int) get_post_meta($id, '_thumbnail_id', true)),
            'taxonomies' => $this->terms($id), 'revision' => EditorRevision::offering($id)];
    }
    /**
     * @return array<mixed>
     */
    public function terms(int $id): array
    {
        $states = [];
        foreach (OfferingTaxonomies::available() as $taxonomy)
        {
            $state = OfferingTaxonomies::state($id, $taxonomy['taxonomy']);
            $terms = [];
            foreach ($state['ids'] ?? [] as $termId)
                $terms[] = OfferingTaxonomies::term(OfferingTaxonomies::getTerm($termId, $taxonomy['taxonomy']));
            $states[] = ['taxonomy' => $taxonomy['taxonomy'], 'terms' => $terms, 'primary' => $state['primary'] ?? 0];
        }

        return $states;
    }
    private function invariants(int $id): string
    {
        $metadata = get_post_meta($id);
        foreach (['_thumbnail_id', 'daytidy_configuration_agent_revision', 'daytidy_categories', 'daytidy_hosts', 'daytidy_locations',
            'daytidy_presenters', 'daytidy_sponsors'] as $key) unset($metadata[$key]);
        foreach (['category', 'host', 'location', 'presenter', 'sponsor'] as $name) unset($metadata['daytidy_daytidy-offering-' . $name]);
        $metadata = array_filter($metadata, static fn($key): bool => strpos($key, 'daytidy_') === 0, ARRAY_FILTER_USE_KEY);
        return hash('sha256', serialize($metadata));
    }
}
