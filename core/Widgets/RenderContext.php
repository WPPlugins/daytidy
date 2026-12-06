<?php
namespace DayTidy\Widgets;

use DayTidy\Config;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Posts\Offering;
use DayTidy\Sessions\Session;
use DayTidy\SingleOffering\Context as LegacyContext;
use DayTidy\SingleOffering\PageResolver;
use DayTidy\Slug;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Webilia\WP\Formats\Date as DateFormat;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use Webilia\WP\Formats\Time as TimeFormat;
use WP_Post;

final class RenderContext
{
    public ?OfferingEntity $offering;
    public bool $preview;
    public bool $native;
    public ?string $content;

    public function __construct(?OfferingEntity $offering, bool $preview = false, bool $native = false, ?string $content = null)
    {
        $this->offering = $offering;
        $this->preview = $preview;
        $this->native = $native;
        $this->content = $content;
    }

    public static function isPreview(): bool
    {
        return (is_admin() && !wp_doing_ajax()) || is_preview() || (defined('REST_REQUEST') && REST_REQUEST)
            || (function_exists('wp_is_rest_endpoint') && wp_is_rest_endpoint());
    }

    public static function legacy(LegacyContext $context): self
    {
        return new self($context->offering(), false, false, $context->content());
    }

    public static function publicPost(int $id, string $type = Offering::PT): ?WP_Post
    {
        $post = $id > 0 ? get_post($id) : null;
        return $post instanceof WP_Post && $post->post_type === $type && $post->post_status === 'publish'
            && $post->post_password === '' ? $post : null;
    }

    /** @param mixed $value */
    public static function id($value): int
    {
        if (!is_int($value) && !is_string($value)) return 0;
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? 0 : $id;
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $blockContext
     */
    public static function native(array $attributes, array $blockContext, bool $preview = false): self
    {
        $explicit = array_key_exists('offeringId', $attributes) ? $attributes['offeringId'] : 0;
        $id = self::id($explicit);
        if ($explicit !== 0 && !$id) return new self(null, $preview, true);
        if (!$id && ($blockContext['postType'] ?? '') === Offering::PT)
            $id = self::id($blockContext['postId'] ?? 0);
        if (!$id && !$preview && is_singular(Offering::PT))
            $id = (int) get_queried_object_id();
        if (!$id && !$preview && is_singular())
        {
            $target = self::id($_GET[PageResolver::QUERY_OFFERING] ?? 0);
            if (self::publicPost($target) && (new PageResolver())->matchesLocalTarget($target, (int) get_queried_object_id()))
                $id = $target;
        }

        if (!$id && $preview && in_array($blockContext['postType'] ?? '', ['', 'wp_template', 'wp_template_part', Offering::PT], true))
        {
            $sample = get_posts([
                'post_type' => Offering::PT, 'post_status' => 'publish', 'has_password' => false,
                'fields' => 'ids', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'ASC',
            ]);
            $id = (int) ($sample[0] ?? 0);
        }

        return new self(self::publicPost($id) ? new OfferingEntity($id, Config::general()) : null, $preview, true);
    }

    public function acceptsRequest(): bool
    {
        if ($this->preview || !$this->offering) return false;
        $id = $this->offering->id();
        if (is_singular(Offering::PT)) return (int) get_queried_object_id() === $id;

        return self::id($_GET[PageResolver::QUERY_OFFERING] ?? 0) === $id && is_singular()
            && (new PageResolver())->matchesLocalTarget($id, (int) get_queried_object_id());
    }

    public function session(): ?Session
    {
        if (!$this->acceptsRequest()) return null;
        $value = is_singular(Offering::PT) ? get_query_var(Slug::sessions()) : ($_GET[PageResolver::QUERY_SESSION] ?? '');
        if (!is_string($value) || !preg_match('/^\d{8}T?\d{6}$/D', $value)) return null;
        $value = str_replace('T', '', $value);
        $date = DateTimeImmutable::createFromFormat('!YmdHis', $value, new DateTimeZone('UTC'));
        if (!$date || $date->format('YmdHis') !== $value) return null;

        try { return Session::getByTimestamp($value, $this->offering); }
        catch (Exception $error) { return null; }
    }

    /** @return array{date?: string, time?: string, sessions?: list<string>} */
    public function prefill(): array
    {
        if (!$this->acceptsRequest()) return [];

        $local = $this->offering->getTimeZone();
        $session = $this->session();
        $date = self::queryValue(PageResolver::QUERY_DATE, DateFormat::tech(), $local);
        $time = self::queryValue(PageResolver::QUERY_TIME, TimeFormat::tech(), $local);
        if ($time === '') $time = self::queryValue(PageResolver::QUERY_TIME, 'H:i', $local);
        if ($session)
        {
            if ($date === '') $date = $session->startDateTime(DateFormat::tech(), $local);
            if ($time === '') $time = $session->startDateTime(TimeFormat::tech(), $local);
        }

        return ['date' => $date, 'time' => $time, 'sessions' => $session
            ? [$session->startDateTime(DateTimeFormat::tech(), new DateTimeZone('UTC'))] : []];
    }

    private static function queryValue(string $key, string $format, DateTimeZone $zone): string
    {
        $value = $_GET[$key] ?? '';
        if (!is_string($value) || $value === '' || strlen($value) > 30 || strpos($value, "\0") !== false) return '';
        $parsed = DateTimeImmutable::createFromFormat('!' . $format, $value, $zone);
        return $parsed && $parsed->format($format) === $value ? $value : '';
    }

    /** Scope the post globals WordPress sets for content filters. */
    public function withPost(callable $render): string
    {
        $post = $this->offering ? get_post($this->offering->id()) : null;
        if (!$post instanceof WP_Post) return '';
        $globals = array_fill_keys(['post', 'id', 'authordata', 'currentday', 'currentmonth', 'page', 'pages', 'multipage', 'more', 'numpages'], true);
        $previous = array_intersect_key($GLOBALS, $globals);
        $GLOBALS['post'] = $post;
        try
        {
            setup_postdata($post);
            return $render();
        }
        finally
        {
            foreach ($globals as $name => $_)
            {
                if (array_key_exists($name, $previous)) $GLOBALS[$name] = $previous[$name];
                else unset($GLOBALS[$name]);
            }
        }
    }
}
