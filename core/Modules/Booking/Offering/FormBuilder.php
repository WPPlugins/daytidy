<?php
namespace DayTidy\Modules\Booking\Offering;

use DayTidy\Menu\Menus\Settings as SettingsMenu;
use DayTidy\Modules\Booking\Offering\Handlers\BookingFormAjaxHandler;
use DayTidy\Options\BookingForm;
use Webilia\WP\Interfaces\Initiable;

class FormBuilder implements Initiable
{
    const TAB = 'booking';

    public function init(): void
    {
        // Form
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__tabs/tabs', [$this, 'tab']);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__output/content', [$this, 'form'], 10, 2);

        // AJAX Handler
        new BookingFormAjaxHandler();
    }

    /**
     * @param mixed[] $tabs
     * @return mixed[]
     */
    public function tab(array $tabs): array
    {
        // Add to Tabs
        $tabs['tabs'][] = [
            'key' => FormBuilder::TAB,
            'label' => esc_html__('Booking', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--ticket',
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
        if ($menu->tab === FormBuilder::TAB)
        {
            // Current Options
            $form = (new BookingForm())->get();

            // Config
            $config = $form['booking'] ?? [];

            // Render Content
            $content = $menu->view()->render('menus.settings.tabs.booking', compact('config'));
        }

        return $content;
    }
}
