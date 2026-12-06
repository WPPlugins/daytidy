<?php
namespace DayTidy\Modules\Offering\Core;

use DayTidy\Html;
use DayTidy\AjaxValidationResult;
use DayTidy\Config;
use DayTidy\Data\OfferingTypes;
use DayTidy\DisplayViews\CardCtaLabel;
use DayTidy\Forms\CustomFields;
use DayTidy\Interfaces\FormGenerator;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Core\Metaboxes\Details;
use DayTidy\Modules\Offering\Core\Metaboxes\OfferingData;
use DayTidy\Modules\Offering\Core\Handlers\AjaxHandlerOfferingData;
use DayTidy\Segments\Offering\OfferingData as OfferingDataSegment;
use DayTidy\Segments\Offering\Sessions as SessionsSegment;
use DayTidy\Segments\Offering\Schedule as ScheduleSegment;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity\Post;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Modules\Offering\Category\Module as CategoryModule;
use DayTidy\Modules\Offering\Location\Module as LocationModule;
use DayTidy\Modules\Offering\Host\Module as HostModule;
use \DayTidy\Modules\Offering\Recurrence\Module as RecurrenceModule;
use DayTidy\Posts\Offering;
use DayTidy\Verticals\Registry as VerticalRegistry;

class Module extends Base implements ModuleInterface
{
    const OFFERING_TYPE_META = 'daytidy_offering_type';
    const OFFERING_FIELDS_META = 'daytidy_offering_fields';
    const OFFERING_FIELDS_NOTICE_TRANSIENT = 'daytidy_offering_fields_errors_';
    const DASHBOARD_SECTION_MAIN = 'main';

    public string $key = 'offering/core';
    public bool $default = true;
    public bool $featured = true;

    public function name(): string
    {
        return esc_html__('Offering', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Create and manage offerings. This core module is required.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'offering',
            'name' => esc_html__('Offering', 'daytidy'),
        ];
    }

    /**
     * Calls when the Module is Enabled (Turned On)
     *
     * @return void
     */
    public function on(): void
    {
        // Offering Post Type
        (new Offering())->init();

        // Category Module
        (new CategoryModule())->on();

        // Location Module
        (new LocationModule())->on();

        // Host Module
        (new HostModule())->on();

        // Recurrence Module
        (new RecurrenceModule())->on();

        // Sessions Segment
        (new SessionsSegment())->init();

        // Schedule Segment
        (new ScheduleSegment())->init();

        // Offering Data Segment
        (new OfferingDataSegment())->init();

        // Offering Visibility
        (new OfferingVisibility())->init();

        // Offering Data
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Details__tabs/tabs', [$this, 'offeringDataTab'], 20, 2);
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'storeOfferingType'], 10, 2);
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'storeOfferingFields'], 20, 2);
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'storeCardCtaLabel'], 25, 2);
        add_action('admin_notices', [$this, 'adminNotices']);

        // Offering Data Settings
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/Forms/Modules__accordion_title/title', [$this, 'settingsAccordionTitle'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerSettings__validate/results', [$this, 'validateSettings'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerSettings__perform/data', [$this, 'normalizeSettings']);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModuleOptions__validate/results', [$this, 'validateModuleOptions'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModuleOptions__perform/data', [$this, 'normalizeSettings']);
        new AjaxHandlerOfferingData();

        // Dashboard Offering Data
        add_filter('DayTidy/F__DayTidy/Modules/Features/Dashboard/Parts/Offering/Editor__sections/sections', [$this, 'dashboardSections']);
        add_filter('DayTidy/F__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__validate/results', [$this, 'validateDashboardSave'], 10, 2);
        add_action('DayTidy/A__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__perform/data', [$this, 'storeDashboardOfferingType'], 8, 2);
        add_action('DayTidy/A__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__perform/data', [$this, 'storeDashboardOfferingFields'], 10, 2);
        add_action('DayTidy/A__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__perform/data', [$this, 'storeDashboardCardCtaLabel'], 25, 2);
    }

    public function validate(AjaxValidationResult $results, array $data): AjaxValidationResult
    {
        // The universal offering engine must stay enabled.
        if (Arr::falsy($data, 'offering/core'))
        {
            $results->addError(esc_html__("The offering engine must be enabled.", 'daytidy'));
        }

        return $results;
    }

    public function optionForm(?FormGenerator $generator = null): string
    {
        $card_cta_field = sprintf(
            '<div class="daytidy-field-row"><div class="daytidy-field-label"><label class="%1$s" for="daytidy-card-cta-label">%2$s</label></div><div class="daytidy-field-control"><input class="%3$s wui-input daytidy-input" type="text" id="daytidy-card-cta-label" name="daytidy[modules][%4$s][card_cta_label]" value="%5$s" placeholder="%6$s"><p class="%7$s">%8$s</p></div></div>',
            Html::get_daytidy_class('fields-label', 'admin'),
            esc_html__('Offering Card Button Text', 'daytidy'),
            Html::get_daytidy_class('fields', 'admin'),
            esc_attr($this->key),
            esc_attr(CardCtaLabel::global()),
            esc_attr(CardCtaLabel::default()),
            Html::get_daytidy_class('description--sm-relaxed', 'admin'),
            esc_html__('Default button text for Offering cards. Leave blank to use View Offering.', 'daytidy')
        );

        return '<div class="daytidy-stack daytidy-stack-xl">' .
            $this->enabledVerticalsForm() .
            $card_cta_field .
            '</div>';
    }

    public function settingsAccordionTitle(string $title, Base $module): string
    {
        if ($module->key !== $this->key) return $title;

        return esc_html__('Offering Setup', 'daytidy');
    }

    /**
     * @param mixed[] $tabs
     * @return mixed[]
     */
    public function offeringDataTab(array $tabs, Details $metabox): array
    {
        if (!$this->hasOfferingFields()) return $tabs;

        $offering_data = new OfferingData($metabox->post_type);

        $offering_data_tab = [
            'key' => 'offering_data',
            'label' => esc_html__('Offering Data', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--layout',
            'callback' => [$offering_data, 'output'],
        ];

        $updated_tabs = [];
        $inserted = false;

        foreach ($tabs['tabs'] as $tab)
        {
            $updated_tabs[] = $tab;

            if (($tab['key'] ?? '') === 'schedule')
            {
                $updated_tabs[] = $offering_data_tab;
                $inserted = true;
            }
        }

        if (!$inserted)
        {
            $updated_tabs[] = $offering_data_tab;
        }

        $tabs['tabs'] = $updated_tabs;

        return $tabs;
    }

    /**
     * @param mixed[] $sections
     * @return mixed[]
     */
    public function dashboardSections(array $sections): array
    {
        if (!$this->hasOfferingFields()) return $sections;
        if (!isset($sections[self::DASHBOARD_SECTION_MAIN]) || !is_array($sections[self::DASHBOARD_SECTION_MAIN])) return $sections;

        $main = [];
        foreach ($sections[self::DASHBOARD_SECTION_MAIN] as $key => $section)
        {
            $main[$key] = $section;

            if ($key === 'schedule')
            {
                $main['offering_data'] = [$this, 'dashboardOfferingData'];
            }
        }

        $sections[self::DASHBOARD_SECTION_MAIN] = $main;

        return $sections;
    }

    /**
     * @param mixed $post
     */
    public function dashboardOfferingData(PostType $PT, $post): string
    {
        return (new OfferingData($PT))->output((int) $post->ID);
    }

    /**
     * @param mixed[] $data
     */
    public function storeOfferingFields(Post $entity, array $data): void
    {
        $this->saveOfferingFields($entity->id(), $data);
    }

    /**
     * @param mixed[] $data
     */
    public function storeDashboardOfferingFields(int $offering_id, array $data): void
    {
        $this->saveOfferingFields($offering_id, $data);
    }

    /**
     * @param mixed[] $data
     */
    public function storeCardCtaLabel(Post $entity, array $data): void
    {
        $this->saveCardCtaLabel($entity->id(), $data);
    }

    /**
     * @param mixed[] $data
     */
    public function storeDashboardCardCtaLabel(int $offering_id, array $data): void
    {
        $this->saveCardCtaLabel($offering_id, $data);
    }

    /**
     * @param mixed[] $results
     * @param mixed[] $data
     * @return mixed[]
     */
    public function validateSettings(array $results, array $data): array
    {
        $validation = AjaxValidationResult::from($results);

        foreach ($this->configurationErrorsFromData($data) as $error)
        {
            $validation->addError($error);
        }

        return $validation->toArray();
    }

    /**
     * @param mixed[] $data
     */
    public function validateModuleOptions(AjaxValidationResult $results, array $data): AjaxValidationResult
    {
        if (Arr::isset($data, 'module') && $data['module'] !== $this->key) return $results;

        foreach ($this->configurationErrorsFromData($data) as $error)
        {
            $results->addError($error);
        }

        return $results;
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    public function normalizeSettings(array $data): array
    {
        if (isset($data['modules'][$this->key]) && is_array($data['modules'][$this->key]))
        {
            $module = $data['modules'][$this->key];
            // Field definitions now have their own editor; other module forms must retain them.
            if (!array_key_exists('fields', $module))
                $data['modules'][$this->key]['fields'] = $this->offeringFields();
            if (array_key_exists(VerticalRegistry::SETTING_ENABLED_VERTICALS, $module))
            {
                $data['modules'][$this->key][VerticalRegistry::SETTING_ENABLED_VERTICALS] =
                    VerticalRegistry::normalizeEnabled($module[VerticalRegistry::SETTING_ENABLED_VERTICALS]);
            }

            if (array_key_exists('card_cta_label', $module))
            {
                $data['modules'][$this->key]['card_cta_label'] = CardCtaLabel::sanitize($module['card_cta_label']);
            }
        }

        if (isset($data['modules'][$this->key]['fields']) && is_array($data['modules'][$this->key]['fields']))
        {
            $data['modules'][$this->key]['fields'] = CustomFields::normalize($data['modules'][$this->key]['fields']);
        }

        return $data;
    }

    /**
     * @param mixed[] $results
     * @param mixed[] $data
     * @return mixed[]
     */
    public function validateDashboardSave(array $results, array $data): array
    {
        $validation = AjaxValidationResult::from($results);

        foreach ($this->valueErrorsFromData($data) as $error)
        {
            $validation->addError($error);
        }

        return $validation->toArray();
    }

    /**
     * @param mixed[] $data
     */
    public function storeOfferingType(Post $entity, array $data): void
    {
        $this->saveOfferingType($entity->id(), $data);
    }

    /**
     * @param mixed[] $data
     */
    public function storeDashboardOfferingType(int $offering_id, array $data): void
    {
        if (!array_key_exists('offering_type', $data)) return;

        $this->saveOfferingType($offering_id, $data);
    }

    public function adminNotices(): void
    {
        $post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;
        if ($post_id <= 0 || get_post_type($post_id) !== Offering::PT) return;

        $messages = get_transient(self::OFFERING_FIELDS_NOTICE_TRANSIENT . $post_id);
        if (!is_array($messages) || !count($messages)) return;

        delete_transient(self::OFFERING_FIELDS_NOTICE_TRANSIENT . $post_id);

        echo '<div class="notice notice-error"><p>' . esc_html__('Offering Data was not saved because some fields are invalid.', 'daytidy') . '</p>';
        echo '<ul>';
        foreach ($messages as $message)
        {
            echo '<li>' . esc_html((string) $message) . '</li>';
        }

        echo '</ul></div>';
    }

    /**
     * @param mixed[] $data
     * @return string[]
     */
    private function configurationErrorsFromData(array $data): array
    {
        $errors = $this->enabledVerticalErrorsFromData($data);
        $fields = $data['modules'][$this->key]['fields'] ?? [];

        if (!is_array($fields)) return $errors;

        return array_merge(
            $errors,
            CustomFields::configurationErrors($fields, false, esc_html__('Offering Data', 'daytidy'))
        );
    }

    /**
     * @param mixed[] $data
     * @return string[]
     */
    private function valueErrorsFromData(array $data): array
    {
        $fields = $this->offeringFields();
        $values = isset($data['offering_fields']) && is_array($data['offering_fields']) ? $data['offering_fields'] : [];
        $errors = CustomFields::validateValues($fields, $values);
        $messages = [];

        foreach ($errors as $error)
        {
            if (isset($error['message']))
            {
                $messages[] = sprintf(
                    // translators: Placeholder values.
                    esc_html__('Offering Data: %s', 'daytidy'),
                    wp_strip_all_tags((string) $error['message'])
                );
            }
        }

        return $messages;
    }

    /**
     * @param mixed[] $data
     */
    private function saveOfferingFields(int $offering_id, array $data): bool
    {
        $fields = $this->offeringFields();
        $values = isset($data['offering_fields']) && is_array($data['offering_fields']) ? $data['offering_fields'] : [];
        $errors = $this->valueErrorsFromData($data);

        if (!count($fields))
        {
            delete_post_meta($offering_id, self::OFFERING_FIELDS_META);
            return true;
        }

        if (count($errors))
        {
            set_transient(self::OFFERING_FIELDS_NOTICE_TRANSIENT . $offering_id, $errors, 60);
            return false;
        }

        delete_transient(self::OFFERING_FIELDS_NOTICE_TRANSIENT . $offering_id);
        update_post_meta(
            $offering_id,
            self::OFFERING_FIELDS_META,
            CustomFields::sanitizeValues($fields, $values)
        );

        return true;
    }

    /**
     * @param mixed[] $data
     */
    private function saveCardCtaLabel(int $offering_id, array $data): void
    {
        if ($offering_id <= 0 || get_post_type($offering_id) !== Offering::PT) return;
        if (!array_key_exists('card_cta_label', $data)) return;

        $label = CardCtaLabel::sanitize($data['card_cta_label']);
        if ($label === '')
        {
            delete_post_meta($offering_id, CardCtaLabel::META);
            return;
        }

        update_post_meta($offering_id, CardCtaLabel::META, $label);
    }

    /**
     * @param mixed[] $data
     */
    private function saveOfferingType(int $offering_id, array $data): void
    {
        update_post_meta($offering_id, self::OFFERING_TYPE_META, $this->resolveOfferingType($offering_id, $data));
    }

    /**
     * @param mixed[] $data
     */
    private function resolveOfferingType(int $offering_id, array $data): string
    {
        $enabled = VerticalRegistry::enabled(Config::module($this->key));
        $allowed = array_flip($enabled);
        $has_stored_type = metadata_exists('post', $offering_id, self::OFFERING_TYPE_META);
        $stored = $has_stored_type ? (string) get_post_meta($offering_id, self::OFFERING_TYPE_META, true) : '';
        $current = $has_stored_type
            ? OfferingTypes::normalize($stored)
            : ($this->isExistingOfferingForTypeResolution($offering_id, $data) ? OfferingTypes::DEFAULT : '');
        $posted = array_key_exists('offering_type', $data)
            ? OfferingTypes::normalize((string) $data['offering_type'])
            : '';

        if ($posted && isset($allowed[$posted])) return $posted;
        if ($posted && $current && $posted === $current) return $current;
        if ($current) return $current;

        return $enabled[0] ?? OfferingTypes::DEFAULT;
    }

    /**
     * @param mixed[] $data
     */
    private function isExistingOfferingForTypeResolution(int $offering_id, array $data): bool
    {
        if (array_key_exists('id', $data)) return (int) $data['id'] > 0;

        $original_status = '';
        if (isset($_POST['original_post_status']))
        {
            $original_status = sanitize_key((string) wp_unslash($_POST['original_post_status']));
        }

        if ($original_status === 'auto-draft') return false;
        if ($offering_id <= 0) return false;

        $post = get_post($offering_id);
        if (!$post) return false;
        if ((string) $post->post_type !== Offering::PT) return false;

        return (string) $post->post_status !== 'auto-draft';
    }

    private function enabledVerticalsForm(): string
    {
        $enabled = VerticalRegistry::enabled(Config::module($this->key));
        $name = 'daytidy[modules][' . $this->key . '][' . VerticalRegistry::SETTING_ENABLED_VERTICALS . '][]';
        $hidden = sprintf('<input type="hidden" name="%s" value="">', esc_attr($name));
        $items = '';

        foreach (VerticalRegistry::options() as $vertical => $label)
        {
            $vertical = sanitize_key((string) $vertical);
            if (!$vertical) continue;

            $preset = VerticalRegistry::preset($vertical);
            $description = (string) ($preset['description'] ?? '');
            $items .= implode('', [
                '<li class="daytidy-list-row daytidy-enabled-verticals-row ' . Html::get_daytidy_class('list-row', 'admin') . '">',
                '<label class="daytidy-enabled-verticals-option ' . Html::get_daytidy_class('fields-label', 'admin') . '">',
                sprintf(
                    '<input type="checkbox" class="daytidy-checkbox ' . Html::get_daytidy_class('fields', 'admin') . '" name="%1$s" value="%2$s" %3$s>',
                    esc_attr($name),
                    esc_attr($vertical),
                    in_array($vertical, $enabled, true) ? 'checked' : ''
                ),
                sprintf(
                    '<span class="daytidy-enabled-verticals-title ' . Html::get_daytidy_class('title--xs', 'admin') . ' daytidy-font-semibold daytidy-leading-tight">%s</span>',
                    esc_html((string) $label)
                ),
                $description ? '<span class="daytidy-enabled-verticals-description ' . Html::get_daytidy_class('description--md', 'admin') . '">' . esc_html($description) . '</span>' : '',
                '</label>',
                '</li>',
            ]);
        }

        return implode('', [
            '<div class="daytidy-stack daytidy-stack-md daytidy-enabled-verticals">',
            '<h4 class="' . Html::get_daytidy_class('title--md', 'admin') . ' daytidy-leading-normal">' . esc_html__('Enabled Verticals', 'daytidy') . '</h4>',
            '<p class="description ' . Html::get_daytidy_class('description--md', 'admin') . '">',
            esc_html__('Choose the booking use cases shown when admins create new offerings.', 'daytidy'),
            '</p>',
            '<fieldset class="daytidy-form-stack"><legend class="screen-reader-text">',
            esc_html__('Enabled Verticals', 'daytidy'),
            '</legend>',
            $hidden,
            '<ul class="daytidy-list daytidy-enabled-verticals-list ' . Html::get_daytidy_class('list', 'admin') . '">',
            $items,
            '</ul></fieldset></div>',
        ]);
    }

    /**
     * @param mixed[] $data
     * @return string[]
     */
    private function enabledVerticalErrorsFromData(array $data): array
    {
        if (!isset($data['modules'][$this->key]) || !is_array($data['modules'][$this->key])) return [];

        $module = $data['modules'][$this->key];
        if (!array_key_exists(VerticalRegistry::SETTING_ENABLED_VERTICALS, $module)) return [];

        if (count(VerticalRegistry::sanitizeEnabled($module[VerticalRegistry::SETTING_ENABLED_VERTICALS]))) return [];

        return [esc_html__('Enable at least one offering vertical.', 'daytidy')];
    }

    /**
     * @return mixed[]
     */
    private function offeringFields(): array
    {
        $config = Config::module($this->key);
        $fields = isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : [];

        return CustomFields::normalize($fields);
    }

    private function hasOfferingFields(): bool
    {
        return count($this->offeringFields()) > 0;
    }
}
