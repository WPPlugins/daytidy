<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

class UrlService
{
    const QUERY_VAR_TOKEN = 'daytidy_portal_token';
    const FLUSH_OPTION = 'daytidy_customer_portal_flush_rewrite';
    const SAMPLE_TOKEN = 'sample-token';

    private TokenService $tokens;

    public function __construct(?TokenService $tokens = null)
    {
        $this->tokens = $tokens ?: new TokenService();
    }

    public function init(): void
    {
        add_action('init', [$this, 'rewriteRules']);
        add_action('init', [$this, 'maybeFlushRewriteRules'], 20);
        add_filter('query_vars', [$this, 'queryVars']);
    }

    public function bookingUrl(int $booking_id): string
    {
        $token = $this->tokens->token($booking_id);
        if ($token === '') return '';

        return $this->tokenUrl($token);
    }

    public function tokenUrl(string $token): string
    {
        $page_id = PortalSettings::pageId();
        if (!PageSetup::isUsablePortalPage($page_id)) return '';

        $permalink = $page_id ? get_permalink($page_id) : '';

        if (!$permalink) return '';

        if (!get_option('permalink_structure') || strpos($permalink, '?') !== false) return $this->fallbackTokenUrl($token, $page_id);

        return trailingslashit($permalink) . rawurlencode($token) . '/';
    }

    public function fallbackTokenUrl(string $token, ?int $page_id = null): string
    {
        $page_id = $page_id === null ? PortalSettings::pageId() : absint($page_id);
        if (!PageSetup::isUsablePortalPage($page_id)) return '';

        $permalink = $page_id ? get_permalink($page_id) : '';
        if (!$permalink) return '';

        return add_query_arg(self::QUERY_VAR_TOKEN, rawurlencode($token), $permalink);
    }

    public function sampleFallbackTokenUrl(?int $page_id = null): string
    {
        return $this->fallbackTokenUrl(self::SAMPLE_TOKEN, $page_id);
    }

    public function currentToken(): string
    {
        $token = (string) get_query_var(self::QUERY_VAR_TOKEN, '');
        if ($token === '' && isset($_GET[self::QUERY_VAR_TOKEN]))
        {
            $token = sanitize_text_field(wp_unslash((string) $_GET[self::QUERY_VAR_TOKEN]));
        }

        return $this->tokens->sanitizeToken($token);
    }

    /**
     * @param string[] $vars
     * @return string[]
     */
    public function queryVars(array $vars): array
    {
        $vars[] = self::QUERY_VAR_TOKEN;

        return $vars;
    }

    public function rewriteRules(): void
    {
        $page_id = PortalSettings::pageId();
        $permalink = $page_id ? get_permalink($page_id) : '';
        if (!$permalink || !get_option('permalink_structure') || strpos($permalink, '?') !== false) return;

        $path = $this->rewritePath($permalink);
        $query = $path ? 'index.php?pagename=' . $path . '&' : 'index.php?';

        add_rewrite_rule(
            '^' . ($path ? preg_quote($path, '#') . '/' : '') . '([a-fA-F0-9]{64})/?$',
            $query . self::QUERY_VAR_TOKEN . '=$matches[1]',
            'top'
        );
    }

    private function rewritePath(string $permalink): string
    {
        $path = trim((string) wp_parse_url($permalink, PHP_URL_PATH), '/');
        $home_path = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');

        if ($home_path !== '' && ($path === $home_path || strpos($path, $home_path . '/') === 0))
        {
            $path = trim(substr($path, strlen($home_path)), '/');
        }

        return $path;
    }

    public function maybeFlushRewriteRules(): void
    {
        if (!get_option(self::FLUSH_OPTION, false)) return;

        delete_option(self::FLUSH_OPTION);
        flush_rewrite_rules(false);
    }

    public static function markRewriteFlush(): void
    {
        update_option(self::FLUSH_OPTION, 1, false);
    }
}
