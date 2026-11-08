<?php
namespace DayTidy\Menu\Menus\Settings\Forms;

use Webilia\UI\Notice;
use DayTidy\Data\GeneralSettings;
use DayTidy\Forms\Fields\Switcher;
use DayTidy\Forms\Fields\Wrapper;
use DayTidy\Forms\Generators\Cols24;
use DayTidy\Interfaces\FormGenerator;
use DayTidy\Plugin\DataRetention as DataRetentionSettings;

class DataRetention extends Base
{
    public function init(): void
    {
        parent::init();

        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerSettings__perform/data', [$this, 'normalizeSettings']);
    }

    /**
     * @param mixed[] $accordions
     * @return mixed[]
     */
    public function accordions(array $accordions, GeneralSettings $settings): array
    {
        $accordions[] = [
            'title' => esc_html__('Data Retention', 'daytidy'),
            'panel_title' => esc_html__('Uninstall Data Retention', 'daytidy'),
            'description' => esc_html__('Decide whether DayTidy data is removed when the plugin is uninstalled.', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--database',
            'content' => $this->generate($settings, new Cols24()),
        ];

        return $accordions;
    }

    public function generate(GeneralSettings $settings, FormGenerator $generator): string
    {
        return $generator->generate([
            new Switcher([
                'label' => esc_html__('Delete data on uninstall', 'daytidy'),
                'description' => esc_html__('Disabled by default. Enable only when uninstalling DayTidy should permanently remove DayTidy-owned bookings, customers, resources, sessions, options, transients, scheduled events, and metadata.', 'daytidy'),
                'id' => 'daytidy_delete_data_on_uninstall',
                'name' => 'daytidy[' . DataRetentionSettings::SETTING_KEY . ']',
                'value' => $settings->deleteDataOnUninstall() ? 1 : 0,
            ]),
            new Wrapper([
                'html' => Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(esc_html__('Warning: when this setting is enabled, uninstalling DayTidy permanently deletes DayTidy-owned data. Leave it disabled to preserve business data for a future reinstall.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]),
            ]),
        ]);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    public function normalizeSettings(array $data): array
    {
        if (array_key_exists(DataRetentionSettings::SETTING_KEY, $data))
        {
            $data[DataRetentionSettings::SETTING_KEY] = !empty($data[DataRetentionSettings::SETTING_KEY]) ? 1 : 0;
        }

        return $data;
    }
}
