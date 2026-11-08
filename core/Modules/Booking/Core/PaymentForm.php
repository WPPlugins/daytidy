<?php
namespace DayTidy\Modules\Booking\Core;

use DayTidy\Html;
use DayTidy\Data\Gateways;
use DayTidy\Menu\Menus\Settings as SettingsMenu;
use DayTidy\Modules\Booking\Core\Handlers\PaymentFormAjaxHandler;
use DayTidy\Options\Payment as PaymentOptions;
use DayTidy\Payment\PaymentGateway;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Initiable;

class PaymentForm implements Initiable
{
    const TAB = 'payment';

    public function init(): void
    {
        // Form
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__tabs/tabs', [$this, 'tab']);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__output/content', [$this, 'form'], 10, 2);

        // AJAX Handler
        new PaymentFormAjaxHandler();
    }

    /**
     * @param mixed[] $tabs
     * @return mixed[]
     */
    public function tab(array $tabs): array
    {
        // Add to Tabs
        $tabs['tabs'][] = [
            'key' => PaymentForm::TAB,
            'label' => esc_html__('Payment', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--payment',
        ];

        return $tabs;
    }

    /**
     * @param string $content
     * @param SettingsMenu $menu
     * @return string
     */
    public function form(string $content, SettingsMenu $menu): string
    {
        // Generate output of the Tab
        if ($menu->tab === PaymentForm::TAB)
        {
            // Config
            $config = (new PaymentOptions())->get();
            if (Arr::not($config)) $config = [];

            // Payment Gateways
            $gateways = Gateways::all();

            // Independent Gateway
            $independents = [];
            $cart_integrated = [];
            foreach ($gateways as $gateway)
            {
                if (!in_array($gateway->type(), [PaymentGateway::INDEPENDENT, PaymentGateway::CART_INTEGRATED], true)) continue;

                $item = [
                    'title_class' => Html::get_daytidy_class('title--sm', 'admin') . ' daytidy-leading-snug',
                    'title' => '<span class="daytidy-payment-gateway-row-title"><span class="daytidy-payment-gateway-row-label">'
                        . $gateway->name()
                        . '</span><span class="daytidy-payment-gateway-row-status">'
                        . ($gateway->enabled() ? '<span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--checkmark-circle" aria-hidden="true"></span></span>' : '')
                        . '</span></span>',
                    'content' => $gateway->config(),
                ];

                if ($gateway->type() === PaymentGateway::CART_INTEGRATED) $cart_integrated[] = $item;
                else $independents[] = $item;
            }

            // Render Content
            $content = $menu->view()->render('menus.settings.tabs.payment-form', compact(
                'config',
                'gateways',
                'independents',
                'cart_integrated'
            ));
        }

        return $content;
    }
}
