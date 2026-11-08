<?php
namespace DayTidy\Modules\Offering\Core;

use DayTidy\Db;
use DayTidy\Posts\Offering;
use DayTidy\PostType;
use Webilia\WP\Interfaces\Entity\Post;

class OfferingVisibility
{
    const META = 'daytidy_public';
    const BACKFILL_VERSION = '1';
    const VERSION_OPTION = 'daytidy_offering_visibility_session_sync_version';
    const OFFSET_OPTION = 'daytidy_offering_visibility_session_sync_offset';
    const CRON_HOOK = 'daytidy_offering_visibility_sync_sessions';
    const BATCH_SIZE = 25;

    public function init(): void
    {
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Settings__status/status', [$this, 'enableSettings']);
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'saveStoredEvent'], 5, 2);
        add_action('DayTidy/A__DayTidy/Post__save/after_save', [$this, 'syncStoredEvent'], 30, 3);
        add_action(
            'DayTidy/A__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__perform/data',
            [$this, 'saveDashboardOffering'],
            30,
            2
        );
        add_action('admin_init', [$this, 'maybeScheduleBackfill']);
        add_action(self::CRON_HOOK, [$this, 'backfillBatch']);
    }

    public function enableSettings(): bool
    {
        return true;
    }

    public static function value(int $offering_id): int
    {
        $value = get_post_meta($offering_id, self::META, true);
        if (trim((string) $value) === '') return 1;

        return (int) $value === 0 ? 0 : 1;
    }

    /**
     * @param mixed[] $data
     */
    public function saveStoredEvent(Post $entity, array $data): void
    {
        $this->saveEvent($entity->id(), $data);
    }

    /**
     * @param mixed[] $data
     */
    public function saveDashboardOffering(int $offering_id, array $data): void
    {
        $this->saveEvent($offering_id, $data);
        $this->syncSessions($offering_id);
    }

    /**
     * @param mixed[] $data
     */
    private function saveEvent(int $offering_id, array $data): void
    {
        if ($offering_id <= 0 || get_post_type($offering_id) !== Offering::PT) return;
        if (!array_key_exists('public', $data)) return;

        update_post_meta($offering_id, self::META, !empty($data['public']) ? 1 : 0);
    }

    /**
     * @param mixed[] $_data
     */
    public function syncStoredEvent(Post $entity, array $_data, PostType $post_type): void
    {
        if ($post_type->PT !== Offering::PT) return;

        $this->syncSessions($entity->id());
    }

    public function syncSessions(int $offering_id): void
    {
        if ($offering_id <= 0 || get_post_type($offering_id) !== Offering::PT) return;

        (new Db())->update(
            'daytidy_sessions',
            ['visible' => self::value($offering_id)],
            ['offering_id' => $offering_id],
            ['%d'],
            ['%d']
        );
    }

    public function maybeScheduleBackfill(): void
    {
        if (get_option(self::VERSION_OPTION, '') === self::BACKFILL_VERSION) return;
        if (wp_next_scheduled(self::CRON_HOOK)) return;

        update_option(self::OFFSET_OPTION, 0, false);
        wp_schedule_single_event(time() + 5, self::CRON_HOOK);
    }

    public function backfillBatch(): void
    {
        $offset = absint(get_option(self::OFFSET_OPTION, 0));
        $ids = get_posts([
            'post_type' => Offering::PT,
            'post_status' => 'any',
            'fields' => 'ids',
            'posts_per_page' => self::BATCH_SIZE,
            'offset' => $offset,
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);

        foreach ($ids as $id)
        {
            $this->syncSessions((int) $id);
        }

        if (count($ids) === self::BATCH_SIZE)
        {
            update_option(self::OFFSET_OPTION, $offset + self::BATCH_SIZE, false);
            wp_schedule_single_event(time() + 5, self::CRON_HOOK);
            return;
        }

        update_option(self::VERSION_OPTION, self::BACKFILL_VERSION, false);
        delete_option(self::OFFSET_OPTION);
    }
}
