<?php
namespace DayTidy\DisplayViews\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Posts\View;
use DayTidy\DisplayViews\Config;
use DayTidy\DisplayViews\Registry;
use DayTidy\DisplayViews\Renderer;
use DayTidy\DisplayViews\Types\GridView;
use DayTidy\DisplayViews\Types\ListView;

class Items extends AjaxHandler implements AjaxHandlerInterface
{
    private bool $public_only;

    public function __construct(bool $public_only = false)
    {
        $this->public_only = $public_only;
        parent::__construct([
            'action' => 'daytidy-view-items' . ($public_only ? '-public' : ''),
            'request_key' => 'daytidy',
            'guest' => true,
            'nonce_action' => $public_only ? 'daytidy-view-public' : 'daytidy-view',
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $view_id = absint($data['view_id'] ?? 0);
        $cursor = sanitize_text_field((string) ($data['cursor'] ?? ''));
        $config = Config::get($view_id);

        $view = (new Renderer())->view($view_id, $config, $this->public_only);

        if ($config['pagination']['method'] === Registry::PAGINATION_DISABLED || (!$view instanceof ListView && !$view instanceof GridView))
        {
            return AjaxResult::failure(esc_html__('This view does not support pagination.', 'daytidy'));
        }

        $page = $view->page($cursor);
        $items = $view->items($page['items']);
        $html = $view->itemsHtml($items);

        return AjaxResult::success('', [
            'html' => $html,
            'next_cursor' => $page['next_cursor'],
            'has_more' => $page['has_more'],
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $view_id = absint($data['view_id'] ?? 0);

        if ($view_id <= 0 || get_post_type($view_id) !== View::PT || get_post_status($view_id) !== 'publish'
            || ($this->public_only && !\DayTidy\Widgets\RenderContext::publicPost($view_id, View::PT)))
        {
            return AjaxValidationResult::invalid([esc_html__('View is invalid.', 'daytidy')]);
        }

        return AjaxValidationResult::valid();
    }
}
