<?php
namespace DayTidy\Modules\Offering\Recurrence;

use DayTidy\Application\Configuration\Schedule;
use DayTidy\Application\ServiceError;
use DayTidy\Data\RepeatTypes;
use DayTidy\Db\SessionScheduler;
use DayTidy\Entities\Advent;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Advent as AdventInterface;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Posts\Offering;
use DayTidy\PostType;
use DayTidy\Recurrence\Factory;
use DayTidy\Recurrence\IntradaySchedule;
use Exception;
use Webilia\WP\Interfaces\Entity\Post;
use DayTidy\TimeZone;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/recurrence';

    public function name(): string
    {
        return esc_html__('Offering Recurrence', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Generate and Use Recurrences', 'daytidy');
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
        add_action('DayTidy/A__DayTidy/Post__save/after_save', [$this, 'rfc'], 10, 3);
        add_action('DayTidy/A__DayTidy/Post__save/after_save', [$this, 'sessions'], 20, 3);
    }

    /**
     * Generate RFC and DTSTART rules
     *
     * @param Post    $entity
     * @param mixed[] $data
     * @param PostType   $post_type
     * @return void
     * @throws Exception
     */
    public function rfc(Post $entity, array $data, PostType $post_type): void
    {
        // Not Offering
        if ($post_type->PT !== Offering::PT) return;
        if ($post_type instanceof Offering && $post_type->preservesSchedule($entity->id())) return;

        if (Schedule::intraday((string) ($data['freq'] ?? ''))) $data = Schedule::editorIntraday($data);
        $this->storeRule($entity, $data, true);
    }

    /** @param array<mixed> $data */
    public function storeRule(Post $entity, array $data, bool $clearCustom = false): void
    {
        $intraday = Schedule::intraday((string) ($data['freq'] ?? ''));
        $intradayOffering = null;
        if ($intraday)
        {
            if (!$entity instanceof AdventInterface) throw new ServiceError(ServiceError::INVALID_STATE);
            $intradayOffering = $entity;
        }

        // Offering Timezone
        $timezone = (new TimeZone($data['timezone'] ?? $entity->id()))->get();

        // Recurrence
        $recurrence = Factory::recurrence($data, $timezone);

        // Invalid Recurrence (Custom, etc.)
        if (!$recurrence)
        {
            if ($clearCustom)
            {
                $entity->meta_delete('daytidy_recurrence_rule');
                $entity->meta_delete('daytidy_dtstart');
            }

            return;
        }

        // DateTime Start Rule
        $dtstart = $recurrence->getDTStartRule();

        // RFC Rule
        $rfc = $recurrence->rfcString();

        // Meta Handler
        $entity->meta_store([
            'daytidy_recurrence_rule' => $rfc,
            'daytidy_dtstart' => $dtstart,
        ]);
        if ($intradayOffering) IntradaySchedule::store($intradayOffering, $data);
    }

    /**
     * Generate Sessions
     *
     * @param Post    $entity
     * @param mixed[] $data
     * @param PostType   $post_type
     * @return void
     * @throws Exception
     */
    public function sessions(Post $entity, array $data, PostType $post_type): void
    {
        // Not a bookable post entity.
        if ($post_type->PT !== Offering::PT) return;
        if ($post_type instanceof Offering && $post_type->preservesSchedule($entity->id())) return;

        // Advent
        $advent = Advent::getInstanceById($entity->id());

        // Frequency
        $frequency = $entity->meta_get('daytidy_freq', RepeatTypes::CUSTOM);

        // Schedule Sessions
        (new SessionScheduler())
            ->reschedule($advent, SessionScheduler::getMaximum($frequency));
    }
}
