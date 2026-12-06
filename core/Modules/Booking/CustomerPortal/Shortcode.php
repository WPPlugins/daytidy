<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Assets;

use DayTidy\Bar;
use DayTidy\Capabilities;
use DayTidy\Shortcode as BaseShortcode;
use DayTidy\Widgets\Presentation;
use DayTidy\Widgets\RenderContext;

class Shortcode extends BaseShortcode
{
    private UrlService $urls;
    private TokenService $tokens;
    private AccessService $access;
    private Repository $repository;
    private Renderer $renderer;

    public function __construct()
    {
        parent::__construct([
            'shortcode' => 'daytidy-customer-portal',
        ]);

        $this->urls = new UrlService();
        $this->tokens = new TokenService();
        $this->access = new AccessService($this->tokens);
        $this->repository = new Repository();
        $this->renderer = new Renderer($this->urls);
    }

    /** @param array<string, mixed> $attributes */
    public static function renderWidget(RenderContext $context, array $attributes): string
    {
        if ($context->preview) return Presentation::placeholder(__('Customer Portal', 'daytidy'));

        return (new self())->output();
    }

    public function output(array $atts = []): string
    {
        if (RenderContext::isPreview()) return Presentation::placeholder(__('Customer Portal', 'daytidy'));

        Assets::enqueueFrontend(['portal']);
        if (current_user_can(Capabilities::MANAGE_SETTINGS))
        {
            Bar::instance()->menu(
                admin_url('admin.php?page=daytidy-settings&tab=booking'),
                esc_html__('Customer Portal Settings', 'daytidy'),
                'customer-portal-settings'
            );
        }

        $token = $this->urls->currentToken();
        if ($token !== '') return $this->detail($token);

        if (!is_user_logged_in()) return $this->renderer->guestRoot();

        return $this->renderer->list($this->repository->currentUserBookingIds());
    }

    private function detail(string $token): string
    {
        $booking_id = $this->tokens->bookingId($token);
        if (!$booking_id || !$this->access->canView($booking_id, $token)) return $this->renderer->invalidAccess();

        return $this->renderer->detail($booking_id, $token, $this->access->canManage($booking_id, $token));
    }
}
