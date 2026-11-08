<?php
namespace DayTidy\Modules\Offering\Core\Metaboxes;

use Carbon\Carbon;
use DayTidy\Data\RepeatTypes;
use Webilia\WP\Date;
use Webilia\WP\DateTime as DateTimeBase;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use DayTidy\TimeZone;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Metadata\Post as PostMeta;

class Schedule extends BaseMetabox implements MetaboxInterface
{
    private string $selected_repeat_type = RepeatTypes::CUSTOM;

    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_schedule',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Schedule', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();
        $this->selected_repeat_type = (string) ($data['daytidy_freq'] ?? RepeatTypes::CUSTOM);

        // Config
        $minutes = Arr::ternary($data, 'daytidy_minutes', []);
        $hours = Arr::ternary($data, 'daytidy_hours', []);
        $days = Arr::ternary($data, 'daytidy_days', []);
        $monthdays = Arr::ternary($data, 'daytidy_monthdays', []);
        $months = Arr::ternary($data, 'daytidy_months', []);
        $setpos = Arr::ternary($data, 'daytidy_setpos', []);
        $duration = Arr::ternary($data, 'daytidy_schedule_duration', []);
        $finish_method = Arr::ternary($data, 'daytidy_finish_method', 'count');

        return self::render('metaboxes.offering.schedule', compact(
            'post_id',
            'metabox',
            'data',
            'minutes',
            'hours',
            'days',
            'monthdays',
            'months',
            'setpos',
            'duration',
            'finish_method',
        ));
    }

    /**
     * Used to generate HTML Class of repeat type sections
     *
     * @param mixed[] $display
     * @return string
     */
    public function dependent(array $display = []): string
    {
        $class = 'daytidy-repeat-type-dependent';

        // Display Related Dependents
        if (Arr::filled($display)) foreach ($display as $type) $class .= ' daytidy-repeat-type-dependent-for-'.$type;

        if (!in_array($this->selected_repeat_type, $display, true)) $class .= ' daytidy-is-hidden';

        return $class;
    }

    /**
     * Used as default value of datetime picker of custom repeat type
     *
     * @return string
     */
    public static function period(): string
    {
        $tomorrow = Date::tomorrow(TimeZone::global());
        return $tomorrow->addHours(8)->format('Y-m-d H:i')
            .' - '
            .$tomorrow->addHours(8)->format('Y-m-d H:i');
    }

    /**
     * Used as default value of start datetime picker
     *
     * @return string
     */
    public static function start(): string
    {
        $tomorrow = Date::tomorrow(TimeZone::global());
        return $tomorrow->addHours(8)->format('Y-m-d H:i');
    }

    /**
     * Used as default value of until datetime picker
     *
     * @return string
     */
    public static function until(): string
    {
        $tomorrow = Date::tomorrow(TimeZone::global());
        return $tomorrow->addHours(8)->addYear()->format('Y-m-d H:i');
    }

    /**
     * Convert UTC array of start and end datetimes to string period
     *
     * @param mixed[] $datetime
     * @return string
     */
    public static function toString(array $datetime): string
    {
        return self::toFormat($datetime['start']) . ' - ' . self::toFormat($datetime['end']);
    }

    /**
     * @param string $datetime
     * @param string $format
     * @return string
     */
    public static function toFormat(string $datetime, string $format = DateTimeBase::FORMAT_STANDARD): string
    {
        return Carbon::parse($datetime)->format($format);
    }
}
