<?php
namespace DayTidy\Licensing\Admin\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Licensing\License;
use DayTidy\Connect\Permissions;
use DayTidy\Connect\Product;
use Webilia\WP\Helpers\Arr;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;

class ActivateLicense extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct(string $action = 'daytidy-activate-license')
    {
        parent::__construct([
            'action' => $action,
            'request_key' => 'daytidy_license',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $result = License::activate(
            sanitize_key((string) ($data['product_id'] ?? '')),
            sanitize_text_field((string) ($data['license_key'] ?? ''))
        );

        return $this->ajaxResult($result);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $errors = [];

        if (Arr::not($data) || empty($data['product_id'])) $errors[] = esc_html__('Product identifier is required.', 'daytidy');
        if (!Permissions::manage() || ($data['product_id'] ?? '') !== Product::ID) $errors[] = esc_html__('You are not allowed to manage this product.', 'daytidy');

        return AjaxValidationResult::fromState(!count($errors), $errors);
    }

    /**
     * @param mixed[] $result
     */
    protected function ajaxResult(array $result): AjaxResult
    {
        $message = esc_html(License::messageForStatus((string) ($result['status'] ?? License::STATUS_UNAVAILABLE)));
        $data = ['reload' => !empty($result['success']) || isset($result['record'])];

        return !empty($result['success'])
            ? AjaxResult::success($message, $data)
            : AjaxResult::failure($message, $data);
    }
}
