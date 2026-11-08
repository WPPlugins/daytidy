<?php
namespace DayTidy\Onboarding;

use DayTidy\Capabilities;
use DayTidy\Posts\Offering;

class State
{
    const OPTION_KEY = 'daytidy_onboarding';

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $state = get_option(self::OPTION_KEY, []);

        return is_array($state) ? $state : [];
    }

    public function completed(): bool
    {
        return trim((string) ($this->get()['completed_at'] ?? '')) !== '';
    }

    public function dismissed(): bool
    {
        return trim((string) ($this->get()['dismissed_at'] ?? '')) !== '';
    }

    public function shouldPrompt(): bool
    {
        if (!is_admin()) return false;
        if ($this->completed() || $this->dismissed()) return false;
        if (!current_user_can(Capabilities::MANAGE_SETTINGS) || !current_user_can(Capabilities::MANAGE_OFFERINGS)) return false;

        return !$this->hasOfferings();
    }

    public function dismiss(): void
    {
        $this->merge([
            'dismissed_at' => current_time('mysql'),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function complete(array $data): void
    {
        $this->merge(array_merge($data, [
            'completed_at' => current_time('mysql'),
        ]));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function merge(array $data): void
    {
        update_option(self::OPTION_KEY, array_merge($this->get(), $data), false);
    }

    private function hasOfferings(): bool
    {
        if (!post_type_exists(Offering::PT)) return false;

        $ids = get_posts([
            'post_type' => Offering::PT,
            'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => 1,
            'fields' => 'ids',
        ]);

        return count($ids) > 0;
    }
}
