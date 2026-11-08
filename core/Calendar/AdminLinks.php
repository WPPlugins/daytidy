<?php
namespace DayTidy\Calendar;

use DayTidy\Form as UiForm;

class AdminLinks
{
    private Access $access;
    private TokenService $tokens;

    public function __construct(?Access $access = null, ?TokenService $tokens = null)
    {
        $this->access = $access ?: new Access();
        $this->tokens = $tokens ?: new TokenService();
    }

    public function control(string $scope, int $id, string $description, string $return_to, bool $in_metabox = false): string
    {
        if (!self::isAvailable()) return '';

        $scope = $this->tokens->sanitizeScope($scope);
        $id = $this->tokens->scopeId($scope, $id);
        if ($scope === '' || !$this->access->canManageFeed($scope, $id)) return '';

        $feed_url = $this->tokens->feedUrl($scope, $id);
        $regenerate_url = $this->tokens->regenerateUrl($scope, $id, $return_to);

        return sprintf(
            '<div class="wui daytidy-ui daytidy-calendar-feed-control%6$s wui-stack daytidy-stack-sm"><p class="description">%1$s</p><div class="daytidy-calendar-feed-actions">%2$s<a class="wui-button daytidy-button wui-button--ghost daytidy-button--ghost daytidy-calendar-feed-regenerate" href="%3$s">%4$s</a></div><p class="description">%5$s</p></div>',
            esc_html($description),
            UiForm::copyableCode([
                'value' => $feed_url,
                'class' => 'daytidy-calendar-feed-url',
                'copy_label' => esc_html__('Copy calendar feed URL', 'daytidy'),
                'button_label' => esc_html__('Copy calendar feed URL', 'daytidy'),
                'button_variant' => 'secondary',
            ]),
            esc_url($regenerate_url),
            esc_html__('Regenerate Feed URL', 'daytidy'),
            esc_html__('Treat this URL like a password. Regenerating it invalidates the previous feed URL.', 'daytidy'),
            $in_metabox ? ' daytidy-calendar-feed-control--metabox' : ''
        );
    }

    public static function isAvailable(): bool
    {
        return has_action('admin_post_' . TokenService::ACTION_FEED)
            && has_action('admin_post_' . TokenService::ACTION_REGENERATE);
    }
}
