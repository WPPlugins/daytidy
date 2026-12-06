<?php
namespace DayTidy\SingleOffering;

use DayTidy\Config as DayTidyConfig;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Posts\Offering;
use DayTidy\Sessions\Session;
use DateTimeZone;
use Exception;
use WP_Query;

class PageResolver
{
    const QUERY_OFFERING = 'daytidy_offering';
    const QUERY_SESSION = 'daytidy_session';
    const QUERY_DATE = 'daytidy_date';
    const QUERY_TIME = 'daytidy_time';
    const QUERY_SESSION_FORMAT = 'YmdHis';

    private bool $noindex = false;

    public function init(): void
    {
        add_action('template_redirect', [$this, 'templateRedirect'], 1);
        add_filter('wp_robots', [$this, 'robots']);
    }

    public function templateRedirect(): void
    {
        if (is_admin() || !is_singular(Offering::PT)) return;

        $offering_id = (int) get_queried_object_id();
        if ($offering_id <= 0 || get_post_type($offering_id) !== Offering::PT) return;
        if ($this->hasLocalPage($offering_id)) return;

        $url = $this->resolvedUrl($offering_id, $this->requestedSession($offering_id));
        if ($url !== '')
        {
            wp_redirect($url, 302);
            exit;
        }

        $this->noindex = true;
        $query = $GLOBALS['wp_query'] ?? null;
        if ($query instanceof WP_Query) $query->set_404();

        status_header(404);
        nocache_headers();
    }

    /**
     * @param array<string, mixed> $robots
     * @return array<string, mixed>
     */
    public function robots(array $robots): array
    {
        if (!$this->noindex) return $robots;

        $robots['noindex'] = true;
        $robots['follow'] = true;

        return $robots;
    }

    public function isGenerated(int $offering_id): bool
    {
        return $this->mode($offering_id) === Config::MODE_GENERATED;
    }

    public function hasLocalPage(int $offering_id): bool
    {
        return in_array($this->mode($offering_id), [Config::MODE_GENERATED, Config::MODE_THEME], true);
    }

    public function mode(int $offering_id): string
    {
        return Config::modeProjection($offering_id)['effective'];
    }

    public function viewUrl(int $offering_id, ?Session $session = null): string
    {
        $config = Config::global();
        $behavior = (string) ($config['view_link_behavior'] ?? Config::LINK_RESOLVED);

        if ($behavior === Config::LINK_PERMALINK) return $this->permalink($offering_id, $session);
        if ($behavior === Config::LINK_HIDE && !$this->hasLocalPage($offering_id)) return '';

        return $this->resolvedUrl($offering_id, $session);
    }

    public function resolvedUrl(int $offering_id, ?Session $session = null): string
    {
        if ($this->hasLocalPage($offering_id)) return $this->permalink($offering_id, $session);

        return $this->targetUrl($offering_id, $session);
    }

    public function matchesLocalTarget(int $offering_id, int $page_id): bool
    {
        if ($page_id <= 0 || get_post_status($page_id) !== 'publish' || $this->hasLocalPage($offering_id)) return false;
        $target = $this->target($offering_id);
        if ($target['type'] === Config::TARGET_PAGE)
            return get_post_type($page_id) === 'page' && $target['page_id'] === $page_id;
        if ($target['type'] !== Config::TARGET_URL) return false;

        $url = wp_parse_url($target['url']);
        $page = wp_parse_url((string) get_permalink($page_id));
        if (!is_array($url) || !is_array($page) || ($url['host'] ?? '') !== ($page['host'] ?? '')
            || ($url['port'] ?? null) !== ($page['port'] ?? null)) return false;
        if (rtrim($url['path'] ?? '/', '/') !== rtrim($page['path'] ?? '/', '/')) return false;

        wp_parse_str($url['query'] ?? '', $target_query);
        wp_parse_str($page['query'] ?? '', $page_query);
        foreach ($page_query as $key => $value)
            if (($target_query[$key] ?? null) !== $value) return false;

        return true;
    }

    public function targetUrl(int $offering_id, ?Session $session = null): string
    {
        $target = $this->target($offering_id);
        $url = $this->targetConfigUrl($target);
        if ($url === '') return '';

        return $this->appendContext($url, $offering_id, $session);
    }

    /**
     * @return mixed[]
     */
    public function target(int $offering_id): array
    {
        $target = Config::normalizeTarget([
            'type' => get_post_meta($offering_id, Config::TARGET_TYPE_META, true),
            'page_id' => get_post_meta($offering_id, Config::TARGET_PAGE_META, true),
            'url' => get_post_meta($offering_id, Config::TARGET_URL_META, true),
        ], true);

        if ($target['type'] !== Config::TARGET_INHERIT) return $target;

        $config = Config::global();

        return Config::normalizeTarget(isset($config['target']) && is_array($config['target']) ? $config['target'] : []);
    }

    /**
     * @param mixed[] $target
     */
    private function targetConfigUrl(array $target): string
    {
        $target = Config::normalizeTarget($target, true);

        if ($target['type'] === Config::TARGET_PAGE)
        {
            $page_id = absint($target['page_id'] ?? 0);
            if ($page_id <= 0 || get_post_status($page_id) !== 'publish') return '';

            return (string) get_permalink($page_id);
        }

        if ($target['type'] === Config::TARGET_URL)
        {
            return esc_url_raw((string) ($target['url'] ?? ''));
        }

        return '';
    }

    private function appendContext(string $url, int $offering_id, ?Session $session = null): string
    {
        $args = [
            self::QUERY_OFFERING => $offering_id,
        ];

        if ($session)
        {
            $utc = new DateTimeZone('UTC');
            $args[self::QUERY_SESSION] = $session->startDateTime(self::QUERY_SESSION_FORMAT, $utc);
        }

        return add_query_arg($args, $url);
    }

    private function permalink(int $offering_id, ?Session $session = null): string
    {
        if ($session) return $session->url();

        return (string) get_permalink($offering_id);
    }

    private function requestedSession(int $offering_id): ?Session
    {
        try
        {
            $offering = new OfferingEntity($offering_id, DayTidyConfig::general());

            return $offering->sessions()->requested();
        }
        catch (Exception $e)
        {
            return null;
        }
    }
}
