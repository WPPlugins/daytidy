<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\Input;
use DayTidy\Application\ServiceError;
use DayTidy\Entities\Notification;
use DayTidy\Modules\Notifications\Defaults;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Modules\Notifications\Renderer;
use DayTidy\Modules;
use DayTidy\Posts\Notification as NotificationPost;

final class SetupNotifications
{
    /**
     * @return array<mixed>
     */
    public function read(int $id): array
    {
        $notification = new Notification($id);
        $trigger = $notification->trigger();
        $required = $notification->requiredRecipient();
        $editable = $notification->type() === Registry::TYPE_EMAIL
            && ($required === null || $trigger === Registry::TRIGGER_CUSTOMER_PORTAL_VERIFICATION_CODE)
            && ($trigger !== Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START || Modules::enabled('notifications/operations'));
        $templates = [];
        foreach (Registry::contexts($trigger) as $context => $definition)
        {
            $value = $notification->template($context);
            $reason = !$editable ? 'notification_managed_in_admin' : null;
            if (($required !== null && $context !== $required) || $context === Registry::CONTEXT_CUSTOM || $this->hasDirectRecipients($value))
                $reason = 'custom_recipients_managed_in_admin';
            $templates[] = ['context' => $context, 'label' => $definition['label'],
                'active' => !empty($value['active']), 'subject' => (string) ($value['subject'] ?? ''),
                'content' => (string) ($value['content'] ?? ''),
                'editable' => $reason === null, 'handoff_reason' => $reason];
        }

        return ['id' => $id, 'title' => get_the_title($id), 'trigger' => $trigger, 'type' => $notification->type(),
            'enabled' => $notification->enabled(), 'editable' => $editable, 'required_context' => $required,
            'templates' => $templates, 'admin_url' => admin_url('post.php?post=' . $id . '&action=edit'), 'allowed_placeholders' => $this->placeholders($trigger),
            'reminder_schedule' => $trigger === Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START ? $notification->reminderSchedule() : null];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function inspect(int $id, array $values): array
    {
        Input::object($values, ['enabled', 'templates', 'reminder_schedule'], 'values');
        if (!$values) Input::invalid('values');
        $before = $this->read($id);
        if (!$before['editable']) return $this->handoff($before, 'notification_managed_in_admin');
        $notification = new Notification($id);
        $after = $before;
        $trigger = $before['trigger'];
        $portal = $trigger === Registry::TRIGGER_CUSTOMER_PORTAL_VERIFICATION_CODE;
        if ($portal && array_diff(array_keys($values), ['templates'])) return $this->handoff($before, 'verification_delivery_required');
        $templates = $notification->templates();
        $rows = array_column($before['templates'], null, 'context');
        $rendered = [];
        $renderer = new Renderer();
        foreach (Input::list($values['templates'] ?? [], 'templates', 10) as $change)
        {
            $change = Input::object($change, ['context', 'active', 'subject', 'content'], 'template');
            if ($portal && array_key_exists('active', $change)) return $this->handoff($before, 'verification_delivery_required');
            $context = Input::choice($change['context'] ?? null, array_keys($rows), 'template.context');
            if (!$rows[$context]['editable']) return $this->handoff($before, $rows[$context]['handoff_reason']);
            if (isset($rendered[$context])) Input::invalid('template.context');
            $template = $templates[$context] ?? Defaults::blankTemplate($trigger, $context);
            if (array_key_exists('active', $change)) $template['active'] = (int) Input::boolean($change['active'], 'template.active');
            foreach (['subject' => 500, 'content' => 16000] as $key => $limit)
            {
                if (!array_key_exists($key, $change)) continue;
                $text = $change[$key];
                if (!is_string($text) || strlen($text) > $limit || ($key === 'subject' && preg_match('/[\x00-\x1f\x7f]/', $text)))
                    Input::invalid("template.$key");
                preg_match_all('/\{([a-z][a-z0-9_]*)\}/i', $text, $tokens);
                if (array_diff($tokens[1], $before['allowed_placeholders'])) Input::invalid("template.$key");
                if ($portal && $key === 'subject' && $tokens[1]) Input::invalid('template.subject');
                if ($key === 'subject') $template[$key] = sanitize_text_field($text);
                else if ($portal)
                {
                    $template[$key] = wp_kses($text, array_fill_keys(['p', 'br', 'strong', 'em', 'ul', 'ol', 'li'], []));
                    if (strpos(wp_strip_all_tags($template[$key]), '{booking_verification_code}') === false)
                        Input::invalid('template.content');
                }
                else $template[$key] = wp_kses_post($text);
            }

            foreach (['subject', 'content'] as $key) $rows[$context][$key] = (string) ($template[$key] ?? '');
            $rows[$context]['active'] = !empty($template['active']);
            $templates[$context] = $template;
            $rendered[$context] = ['context' => $context,
                'subject' => $renderer->renderExample($template, $context, 'subject'),
                'content' => $renderer->renderExample($template, $context, 'content')];
        }

        $after['templates'] = array_values($rows);
        if (array_key_exists('enabled', $values))
        {
            $after['enabled'] = Input::boolean($values['enabled'], 'enabled');
            if ($after['enabled'] && !$before['enabled'])
                foreach ($templates as $context => $template)
                    if (!empty($template['active']) && ($context === Registry::CONTEXT_CUSTOM || $this->hasDirectRecipients($template)))
                        return $this->handoff($before, 'custom_recipients_managed_in_admin');
        }

        if (array_key_exists('reminder_schedule', $values))
        {
            if ($before['reminder_schedule'] === null) Input::invalid('reminder_schedule');
            $schedule = Input::object($values['reminder_schedule'], ['value', 'unit'], 'reminder_schedule');
            $unit = Input::choice($schedule['unit'] ?? null, ['minutes', 'hours', 'days'], 'unit');
            $maximum = ['minutes' => 43200, 'hours' => 720, 'days' => 30];
            $after['reminder_schedule'] = ['value' => Input::integer($schedule['value'] ?? null, 'value', 1, $maximum[$unit]), 'unit' => $unit];
        }

        $data = ['type' => $before['type'], 'trigger' => $trigger, 'enabled' => $after['enabled'],
            'templates' => $templates, 'reminder_schedule' => $after['reminder_schedule'] ?? $notification->reminderSchedule()];
        $revision = hash('sha256', serialize([$notification->templates(), $notification->reminderSchedule(), $before]));
        return compact('id', 'before', 'after', 'data', 'revision') + ['sample' => array_values($rendered)];
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function write(array $plan, callable $defer): array
    {
        $id = $plan['id'];
        $post = new NotificationPost();
        $post->storeConfiguration($post->entity($id), $plan['data'], $defer);
        $saved = $this->read($id);
        if ($saved !== $plan['after']) throw new ServiceError('configuration_conflict');
        return $saved;
    }

    /**
     * @param array<mixed> $before
     * @return array<mixed>
     */
    private function handoff(array $before, string $reason): array
    {
        return ['before' => $before, 'after' => $before, 'conflict' => 'browser_required',
            'effects' => ['reason' => $reason, 'admin_url' => $before['admin_url']]];
    }

    /** @param array<mixed> $template */
    private function hasDirectRecipients(array $template): bool
    {
        foreach (['to', 'cc', 'bcc'] as $key)
            if (!empty($template[$key]['users']) || !empty($template[$key]['roles']) || !empty($template[$key]['emails']))
                return true;
        return false;
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $trigger): array
    {
        if ($trigger === Registry::TRIGGER_CUSTOMER_PORTAL_VERIFICATION_CODE)
            return ['booking_verification_code', 'booking_verification_code_expiry_minutes'];
        if (Registry::requiredRecipient($trigger) !== null) return [];
        $keys = [];
        foreach (Registry::placeholders() as $items) $keys = array_merge($keys, array_keys($items));
        return array_values(array_intersect((new Renderer())->examplePlaceholders(), $keys));
    }
}
