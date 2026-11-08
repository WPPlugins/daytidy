<?php
namespace DayTidy\Calendar;

class AdminActions
{
    private Access $access;
    private TokenService $tokens;

    public function __construct(?Access $access = null, ?TokenService $tokens = null)
    {
        $this->access = $access ?: new Access();
        $this->tokens = $tokens ?: new TokenService();
    }

    public function init(): void
    {
        add_action('admin_post_' . TokenService::ACTION_REGENERATE, [$this, 'regenerate']);
        add_action('admin_notices', [$this, 'notice']);
    }

    public function regenerate(): void
    {
        check_admin_referer(TokenService::NONCE_ACTION);

        $scope = $this->tokens->sanitizeScope($this->queryString('scope'));
        $id = $this->tokens->scopeId($scope, $this->queryId('id'));

        if ($scope === '' || !$this->access->canManageFeed($scope, $id))
        {
            wp_die(esc_html__('You do not have permission to manage this calendar feed.', 'daytidy'));
        }

        $this->tokens->regenerate($scope, $id);

        $return_to = esc_url_raw($this->queryUrl('return_to')) ?: admin_url();
        $return_to = wp_validate_redirect($return_to, admin_url());

        wp_safe_redirect(add_query_arg('daytidy_calendar_feed', 'regenerated', $return_to));
        exit;
    }

    public function notice(): void
    {
        $message = sanitize_key($this->queryString('daytidy_calendar_feed'));
        if ($message !== 'regenerated') return;

        printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html__('Calendar feed URL regenerated.', 'daytidy')
        );
    }

    private function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_scalar($value) ? sanitize_text_field(wp_unslash((string) $value)) : '';
    }

    private function queryId(string $key): int
    {
        $value = $_GET[$key] ?? 0;

        return is_scalar($value) ? absint(wp_unslash((string) $value)) : 0;
    }

    private function queryUrl(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_scalar($value) ? wp_unslash((string) $value) : '';
    }
}
