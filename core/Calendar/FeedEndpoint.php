<?php
namespace DayTidy\Calendar;

class FeedEndpoint
{
    use QueryInput;

    private TokenService $tokens;
    private FeedQuery $query;
    private IcsRenderer $renderer;

    public function __construct(?TokenService $tokens = null, ?FeedQuery $query = null, ?IcsRenderer $renderer = null)
    {
        $this->tokens = $tokens ?: new TokenService();
        $this->query = $query ?: new FeedQuery();
        $this->renderer = $renderer ?: new IcsRenderer();
    }

    public function init(): void
    {
        add_action('admin_post_' . TokenService::ACTION_FEED, [$this, 'serve']);
        add_action('admin_post_nopriv_' . TokenService::ACTION_FEED, [$this, 'serve']);
    }

    public function serve(): void
    {
        $scope = $this->tokens->sanitizeScope($this->queryString('scope'));
        $id = $this->tokens->scopeId($scope, $this->queryId('id'));
        $token = $this->tokens->sanitizeToken($this->queryString('token'));

        if (!$this->tokens->matches($scope, $id, $token))
        {
            status_header(403);
            nocache_headers();
            echo esc_html__('Invalid calendar feed.', 'daytidy');
            exit;
        }

        $name = $this->calendarName($scope, $id);
        $ics = $this->renderer->render($this->query->events($scope, $id), $name);

        if (!headers_sent())
        {
            status_header(200);
            header('Content-Type: text/calendar; charset=UTF-8');
            header('Content-Disposition: inline; filename="daytidy-calendar.ics"');
            header('X-Robots-Tag: noindex, nofollow', true);
        }

        do_action('DayTidy/A__DayTidy/Calendar/Feed__served', $scope, $id, $ics);

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Calendar feeds must be served as raw RFC 5545 content, not HTML.
        echo $ics;
        exit;
    }

    private function calendarName(string $scope, int $id): string
    {
        if ($scope === TokenService::SCOPE_OFFERING && $id > 0)
        {
            $title = get_the_title($id);
            // translators: Placeholder values.
            return $title ? sprintf(esc_html__('DayTidy - %s', 'daytidy'), $title) : esc_html__('DayTidy Offering Bookings', 'daytidy');
        }

        if ($scope === TokenService::SCOPE_RESOURCE && $id > 0)
        {
            // translators: Placeholder values.
            return sprintf(esc_html__('DayTidy Resource #%d Bookings', 'daytidy'), $id);
        }

        return esc_html__('DayTidy Bookings', 'daytidy');
    }
}
