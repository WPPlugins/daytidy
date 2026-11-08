<?php
namespace DayTidy\Menu\Menus\Settings\Forms;

use DayTidy\Config;
use DayTidy\Data\GeneralSettings;
use DayTidy\Forms\Generators\Cols24;
use DayTidy\Modules as ModulesDatabase;

class Modules extends Base
{
    /** @var array<string, string> */
    private const ACCORDION_ICONS = [
        'offering/core' => 'wui-icon daytidy-admin-icon wui-icon--auction',
        'offering/midnight' => 'wui-icon daytidy-admin-icon wui-icon--time-half-pass',
        'offering/currency' => 'wui-icon daytidy-admin-icon wui-icon--payment',
        'offering/host' => 'wui-icon daytidy-admin-icon wui-icon--account',
        'offering/location' => 'wui-icon daytidy-admin-icon wui-icon--map-pin',
        'offering/agenda' => 'wui-icon daytidy-admin-icon wui-icon--list-view',
        'offering/recurrence' => 'wui-icon daytidy-admin-icon wui-icon--clipboard-clock',
        'offering/info_link' => 'wui-icon daytidy-admin-icon wui-icon--link-square',
        'offering/category' => 'wui-icon daytidy-admin-icon wui-icon--general',
        'offering/multiple_category' => 'wui-icon daytidy-admin-icon wui-icon--general',
        'offering/tag' => 'wui-icon daytidy-admin-icon wui-icon--hot-price',
        'offering/label' => 'wui-icon daytidy-admin-icon wui-icon--ticket',
        'offering/cost' => 'wui-icon daytidy-admin-icon wui-icon--payment',
        'booking/core' => 'wui-icon daytidy-admin-icon wui-icon--ticket',
        'booking/offering' => 'wui-icon daytidy-admin-icon wui-icon--ticket',
        'booking/coupons' => 'wui-icon daytidy-admin-icon wui-icon--hot-price',
        'resources/core' => 'wui-icon daytidy-admin-icon wui-icon--account',
        'views/core' => 'wui-icon daytidy-admin-icon wui-icon--layout',
        'notifications/core' => 'wui-icon daytidy-admin-icon wui-icon--inbox',
        'integrations/block_editor' => 'wui-icon daytidy-admin-icon wui-icon--general',
    ];

    /**
     * Add Module Forms as Accordion to General Settings
     *
     * @param mixed[] $accordions
     * @param GeneralSettings $settings
     * @return mixed[]
     */
    public function accordions(array $accordions, GeneralSettings $settings): array
    {
        // Current Options
        $config = Config::modules();

        // Modules
        $modules = ModulesDatabase::get();

        if (count($modules))
        {
            /** @var \DayTidy\Modules\Base $module */
            foreach ($modules as $module)
            {
                if (!$module->enabled($config)) continue;

                $form = $module->optionForm(new Cols24());
                if (!$form) continue;

                $title = apply_filters(
                    'DayTidy/F__DayTidy/Menu/Menus/Settings/Forms/Modules__accordion_title/title',
                    $module->name(),
                    $module
                );

                $accordions[] = [
                    'title' => $title,
                    'description' => esc_html__('Configure the options for this module.', 'daytidy'),
                    'icon' => self::ACCORDION_ICONS[$module->key] ?? 'wui-icon daytidy-admin-icon wui-icon--settings',
                    'content' => $form,
                ];
            }
        }

        return $accordions;
    }
}
