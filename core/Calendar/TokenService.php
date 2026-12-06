<?php
namespace DayTidy\Calendar;

class TokenService
{
    const ACTION_FEED = 'daytidy_calendar_feed';
    const ACTION_REGENERATE = 'daytidy_calendar_feed_regenerate';
    const NONCE_ACTION = 'daytidy-calendar-feed-regenerate';

    const SCOPE_ALL = 'all';
    const SCOPE_OFFERING = 'offering';
    const SCOPE_RESOURCE = 'resource';

    /**
     * @return string[]
     */
    public static function scopes(): array
    {
        return [
            self::SCOPE_ALL,
            self::SCOPE_OFFERING,
            self::SCOPE_RESOURCE,
        ];
    }

    public function feedUrl(string $scope, int $id = 0): string
    {
        $scope = $this->sanitizeScope($scope);
        $id = $this->scopeId($scope, $id);
        if ($scope === '') return '';

        return add_query_arg([
            'action' => self::ACTION_FEED,
            'scope' => $scope,
            'id' => $id,
            'token' => $this->token($scope, $id),
        ], admin_url('admin-post.php'));
    }

    public function regenerateUrl(string $scope, int $id, string $return_to): string
    {
        $scope = $this->sanitizeScope($scope);
        $id = $this->scopeId($scope, $id);
        if ($scope === '') return '';

        return wp_nonce_url(add_query_arg([
            'action' => self::ACTION_REGENERATE,
            'scope' => $scope,
            'id' => $id,
            'return_to' => $return_to,
        ], admin_url('admin-post.php')), self::NONCE_ACTION);
    }

    public function matches(string $scope, int $id, string $token): bool
    {
        $scope = $this->sanitizeScope($scope);
        $id = $this->scopeId($scope, $id);
        $token = $this->sanitizeToken($token);
        if ($scope === '' || $token === '') return false;

        return hash_equals($this->token($scope, $id), $token);
    }

    public function regenerate(string $scope, int $id): bool
    {
        $scope = $this->sanitizeScope($scope);
        $id = $this->scopeId($scope, $id);
        if ($scope === '') return false;

        return update_option($this->versionOption($scope, $id), wp_generate_password(32, false, false), false);
    }

    public function clearResourceVersionCache(int $id): void
    {
        wp_cache_delete($this->versionOption(self::SCOPE_RESOURCE, $id), 'options');
        wp_cache_delete('notoptions', 'options');
    }

    public function token(string $scope, int $id = 0): string
    {
        $scope = $this->sanitizeScope($scope);
        $id = $this->scopeId($scope, $id);
        if ($scope === '') return '';

        return hash_hmac('sha256', implode('|', [
            'daytidy-calendar-feed',
            $scope,
            (string) $id,
            $this->version($scope, $id),
            home_url('/'),
        ]), wp_salt('auth'));
    }

    public function sanitizeScope(string $scope): string
    {
        $scope = sanitize_key($scope);

        return in_array($scope, self::scopes(), true) ? $scope : '';
    }

    public function sanitizeToken(string $token): string
    {
        $token = strtolower(trim($token));

        return preg_match('/^[a-f0-9]{64}$/', $token) ? $token : '';
    }

    public function scopeId(string $scope, int $id): int
    {
        return $scope === self::SCOPE_ALL ? 0 : max(0, absint($id));
    }

    private function version(string $scope, int $id): string
    {
        $version = (string) get_option($this->versionOption($scope, $id), '');

        return $version !== '' ? $version : '1';
    }

    private function versionOption(string $scope, int $id): string
    {
        return 'daytidy_calendar_feed_version_' . $scope . '_' . $id;
    }
}
