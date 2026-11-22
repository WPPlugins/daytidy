<?php
namespace DayTidy\Modules\Notifications\Metaboxes;

use DayTidy\Html;
use DayTidy\Assets;
use DayTidy\Entities\Notification as NotificationEntity;
use DayTidy\Form;
use DayTidy\Metabox as BaseMetabox;
use Webilia\UI\Modal;
use DayTidy\Modules\Notifications\Defaults;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Posts\Booking;
use DayTidy\Posts\Notification;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Interfaces\PostType;

class Details extends BaseMetabox implements MetaboxInterface
{
    /**
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_notification_details',
            'PT' => Notification::PT,
            'post_type' => $post_type,
            'context' => self::CONTEXT_NORMAL,
            'priority' => self::PRIORITY_HIGH,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Message Template', 'daytidy');
    }

    public function output(int $post_id): string
    {
        (new Assets())->editor();
        (new Assets())->media();

        $notification = new NotificationEntity($post_id);
        $trigger = $notification->trigger();
        $type = $notification->type();
        $is_new = $this->isNewNotification($post_id);
        $enabled = $is_new ? false : $notification->enabled();
        $required_recipient = $notification->requiredRecipient();
        $contexts = Registry::contexts($trigger);
        $templates = $this->templates($notification, $trigger, $is_new);
        $reminder_schedule = $notification->reminderSchedule();
        $allow_extra_recipients = Registry::allowsExtraRecipients($trigger);
        $bookings = $this->recentBookings();
        $metabox = $this;

        return self::render('metaboxes.notification.details', compact(
            'post_id',
            'notification',
            'trigger',
            'type',
            'enabled',
            'required_recipient',
            'contexts',
            'templates',
            'reminder_schedule',
            'allow_extra_recipients',
            'bookings',
            'metabox'
        ));
    }

    /**
     * @return mixed[]
     */
    public function templates(NotificationEntity $notification, string $trigger, bool $blank = false): array
    {
        $saved = $notification->templates();
        $templates = [];

        foreach (Registry::contexts($trigger) as $context => $details)
        {
            $defaults = $blank
                ? Defaults::blankTemplate($trigger, $context)
                : Defaults::template($trigger, $context);
            $template = isset($saved[$context]) && is_array($saved[$context]) ? $saved[$context] : [];

            $templates[$context] = array_replace_recursive($defaults, $template);
        }

        return $templates;
    }

    private function isNewNotification(int $post_id): bool
    {
        return get_post_status($post_id) === 'auto-draft';
    }

    /**
     * @return string[]
     */
    public function recentBookings(): array
    {
        $posts = get_posts([
            'post_type' => Booking::PT,
            'post_status' => 'publish',
            'posts_per_page' => 20,
            'orderby' => 'date',
            'order' => 'DESC',
        ]);

        $bookings = [];
        foreach ($posts as $post)
        {
            $ref = get_post_meta($post->ID, 'daytidy_ref', true);
            $bookings[$post->ID] = trim($post->post_title . ($ref ? ' (' . $ref . ')' : ''));
        }

        return $bookings;
    }

    /**
     * @param mixed[] $value
     */
    public function picker(string $name, array $value, bool $includeToLabel = false): string
    {
        $selected_users = isset($value['users']) && is_array($value['users']) ? array_map('absint', $value['users']) : [];
        $selected_roles = isset($value['roles']) && is_array($value['roles']) ? array_map('sanitize_key', $value['roles']) : [];
        $emails = isset($value['emails']) ? (string) $value['emails'] : '';

        $label = $includeToLabel ? sprintf('<span class="screen-reader-text">%s</span>', esc_html__('Custom To', 'daytidy')) : '';

        return implode('', [
            '<div class="daytidy-notification-picker">',
            $label,
            $this->roleCheckboxes($name, $selected_roles),
            Form::autosuggest([
                'name' => $name . '[users]',
                'source' => 'users',
                'values' => $selected_users,
                'label' => esc_html__('Users', 'daytidy'),
                'placeholder' => esc_html__('Search users by name or email', 'daytidy'),
                'class' => 'daytidy-notification-picker-group',
                'input_attributes' => [
                    'autofocus' => true,
                ],
            ]),
            $this->customEmails($name, $emails),
            '</div>',
        ]);
    }

    /**
     * @param mixed[] $value
     */
    public function recipientModal(string $label, string $name, array $value, string $enabled_name, bool $enabled): string
    {
        $id = 'daytidy-notification-recipient-modal-' . md5($name . $label);
        $title = sprintf(
            /* translators: %s: recipient field label. */
            esc_html__('%s Settings', 'daytidy'),
            $label
        );

        return implode('', [
            '<div class="daytidy-notification-recipient-settings wui-card wui-stack">',
            '<div class="daytidy-notification-recipient-settings-header wui-section__header">',
            '<div class="daytidy-notification-recipient-switch">',
            sprintf('<label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="%1$s">%2$s</label>', esc_attr($id . '-enabled'), esc_html($label)),
            Form::switcher([
                'id' => $id . '-enabled',
                'name' => $enabled_name,
                'value' => $enabled ? 1 : 0,
            ]),
            '</div>',
            sprintf(
                '<button type="button" class="wui-button daytidy-button wui-button--tertiary daytidy-button--tertiary wui-button--icon daytidy-button--icon daytidy-notification-recipient-modal-open" data-wui-modal-open="#%1$s" aria-controls="%1$s" aria-haspopup="dialog" aria-expanded="false"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--settings" aria-hidden="true"></span></span><span class="screen-reader-text">%2$s</span></button>',
                esc_attr($id),
                esc_html($title)
            ),
            '</div>',
            sprintf('<p class="' . Html::get_daytidy_class('description--sm-relaxed', 'admin') . ' daytidy-notification-recipient-summary">%s</p>', esc_html($this->recipientSummary($value))),
            Modal::render([
                'mount_to_body' => true,
                'close_label' => __('Close', 'daytidy'),
                'id' => $id,
                'title' => $title,
                'class' => 'daytidy-ui daytidy-notification-recipient-modal',
                'form_id' => 'post',
                'body_html' => $this->picker($name, $value),
                'footer_html' => sprintf(
                    '<button type="button" class="wui-button daytidy-button daytidy-notification-recipient-modal-done" data-wui-modal-close>%s</button>',
                    esc_html__('Done', 'daytidy')
                ),
            ]),
            '</div>',
        ]);
    }

    /**
     * @param string[] $selected_roles
     */
    private function roleCheckboxes(string $name, array $selected_roles): string
    {
        $items = '';
        foreach (wp_roles()->roles as $role => $details)
        {
            $details = (array) $details;
            $id = 'daytidy-notification-role-' . md5($name . $role);

            $items .= sprintf(
                '<label class="wui-choice ' . Html::get_daytidy_class('fields-label', 'admin') . '" for="%1$s"><input type="checkbox" class="' . Html::get_daytidy_class('fields', 'admin') . '" id="%1$s" name="%2$s[roles][]" value="%3$s" %4$s><span class="daytidy-notification-recipient-role-label">%5$s</span></label>',
                esc_attr($id),
                esc_attr($name),
                esc_attr($role),
                checked(in_array($role, $selected_roles, true), true, false),
                esc_html((string) ($details['name'] ?? $role))
            );
        }

        return implode('', [
            '<div class="daytidy-notification-picker-group daytidy-notification-picker-roles ' . Html::get_daytidy_class('fields-gap', 'admin') . '">',
            sprintf('<div class="' . Html::get_daytidy_class('title--sm', 'admin') . ' daytidy-leading-snug daytidy-notification-picker-label">%s</div>', esc_html__('Roles', 'daytidy')),
            sprintf('<div class="daytidy-notification-role-checkboxes">%s</div>', $items),
            '</div>',
        ]);
    }

    private function customEmails(string $name, string $emails): string
    {
        $id = 'daytidy-notification-emails-' . md5($name);

        return implode('', [
            '<div class="daytidy-notification-picker-group daytidy-notification-picker-emails ' . Html::get_daytidy_class('fields-gap', 'admin') . '">',
            sprintf('<label class="daytidy-notification-picker-label ' . Html::get_daytidy_class('fields-label', 'admin') . '" for="%s">%s</label>', esc_attr($id), esc_html__('Custom Emails', 'daytidy')),
            sprintf('<textarea id="%1$s" name="%2$s[emails]" rows="4" class="wui-textarea daytidy-textarea ' . Html::get_daytidy_class('fields', 'admin') . ' widefat" placeholder="name@example.com">', esc_attr($id), esc_attr($name)),
            esc_textarea($emails),
            '</textarea>',
            '</div>',
        ]);
    }

    /**
     * @param mixed[] $value
     */
    private function recipientSummary(array $value): string
    {
        $parts = [];
        $user_count = isset($value['users']) && is_array($value['users']) ? count(array_filter($value['users'])) : 0;
        $role_count = isset($value['roles']) && is_array($value['roles']) ? count(array_filter($value['roles'])) : 0;
        $email_count = $this->customEmailCount((string) ($value['emails'] ?? ''));

        if ($user_count)
        {
            $parts[] = sprintf(
                /* translators: %d: user count. */
                _n('%d user', '%d users', $user_count, 'daytidy'),
                $user_count
            );
        }

        if ($role_count)
        {
            $parts[] = sprintf(
                /* translators: %d: role count. */
                _n('%d role', '%d roles', $role_count, 'daytidy'),
                $role_count
            );
        }

        if ($email_count)
        {
            $parts[] = sprintf(
                /* translators: %d: custom email count. */
                _n('%d custom email', '%d custom emails', $email_count, 'daytidy'),
                $email_count
            );
        }

        if (!count($parts))
        {
            return esc_html__('No extra recipients selected.', 'daytidy');
        }

        return implode(', ', $parts);
    }

    private function customEmailCount(string $emails): int
    {
        $emails = trim($emails);
        if (!$emails) return 0;

        $items = preg_split('/[\s,]+/', $emails, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($items)) return 0;

        return count($items);
    }

    /**
     * @param int[] $ids
     */
    public function attachments(string $name, array $ids): string
    {
        $items = '';
        foreach ($ids as $id)
        {
            $id = absint($id);
            $filename = $this->attachmentFilename($id);
            $url = $this->attachmentUrl($id);
            $remove_label = sprintf(
                /* translators: %s: attachment file name. */
                __('Remove %s', 'daytidy'),
                $filename
            );
            $remove_button = Form::iconButton([
                'class' => 'daytidy-notification-attachment-remove',
                'icon' => 'wui-icon daytidy-admin-icon wui-icon--delete',
                'label' => $remove_label,
            ]);

            $items .= sprintf(
                '<li class="daytidy-notification-attachment daytidy-list-row ' . Html::get_daytidy_class('list-row', 'admin') . '" data-id="%1$s"><input type="hidden" name="%2$s[]" value="%1$s"><a href="%3$s" class="daytidy-notification-attachment-preview daytidy-list-row-primary ' . Html::get_daytidy_class('list-row-primary', 'admin') . '" data-id="%1$s">%4$s</a>%5$s</li>',
                esc_attr((string) $id),
                esc_attr($name),
                esc_url($url),
                esc_html($filename),
                $remove_button
            );
        }

        return sprintf(
            '<div class="daytidy-notification-attachments" data-name="%1$s"><ul class="daytidy-list daytidy-editable-collection daytidy-notification-attachment-list ' . Html::get_daytidy_class('list', 'admin') . '">%2$s<li class="daytidy-notification-attachment-empty-message%4$s">%5$s</li></ul><button type="button" class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary daytidy-notification-attachment-add">%3$s</button></div>',
            esc_attr($name),
            $items,
            esc_html__('Add Attachment', 'daytidy'),
            $items !== '' ? ' daytidy-is-hidden' : '',
            esc_html__('No attachments added yet.', 'daytidy')
        );
    }

    private function attachmentFilename(int $id): string
    {
        $file = get_attached_file($id);
        if (is_string($file) && trim($file)) return wp_basename($file);

        $url = wp_get_attachment_url($id);
        if (is_string($url) && trim($url))
        {
            $path = wp_parse_url($url, PHP_URL_PATH);
            if (is_string($path) && trim($path)) return wp_basename($path);
        }

        $title = get_the_title($id);
        if ($title) return $title;

        return sprintf(
            /* translators: %d: attachment ID. */
            __('Attachment #%d', 'daytidy'),
            $id
        );
    }

    private function attachmentUrl(int $id): string
    {
        $url = wp_get_attachment_url($id);
        if (is_string($url) && trim($url)) return $url;

        $edit_url = get_edit_post_link($id, '');
        if (is_string($edit_url) && trim($edit_url)) return $edit_url;

        return '#';
    }

    /**
     * @return string[]
     */
    public function collectionLabels(): array
    {
        return [
            'participant_list' => esc_html__('Participant List Item', 'daytidy'),
            'option_list' => esc_html__('Option List Item', 'daytidy'),
            'session_list' => esc_html__('Sessions List Item', 'daytidy'),
        ];
    }

    /**
     * @param mixed[] $template
     */
    public function collectionTemplateValue(array $template, string $collection): string
    {
        return $this->decodeEntities((string) ($template['collections'][$collection] ?? ''));
    }

    public function nonce(): string
    {
        return Form::nonce(Notification::PT, Notification::NONCE);
    }

    private function decodeEntities(string $value): string
    {
        for ($i = 0; $i < 5; $i++)
        {
            $decoded = html_entity_decode($value, ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
            if ($decoded === $value) break;

            $value = $decoded;
        }

        return $value;
    }
}
