<?php
namespace DayTidy\Modules\Offering\Agenda\Handlers;

use DayTidy\Forms\Clients\Metabox as MetaboxForm;
use DayTidy\Interfaces\Form as FormInterface;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Metabox extends MetaboxForm implements FormInterface
{
    public function save(Entity $entity, array $values = []): bool
    {
        // Agenda Data
        $agenda = $this->agenda($values);

        // Save
        $entity->meta_save('daytidy_agenda', $agenda);

        // Return
        return true;
    }

    /**
     * Get standardized agenda
     *
     * @param mixed[] $values
     * @return mixed[]
     */
    public function agenda(array $values): array
    {
        // All Agenda
        $agenda = Arr::filled($values, 'agenda') ? $values['agenda'] : [];
        if (!is_array($agenda)) return [];

        // Remove Template
        if (Arr::isset($agenda, ':d:')) unset($agenda[':d:']);

        $cleaned = [];
        foreach ($agenda as $day)
        {
            if (!is_array($day)) continue;

            $rows = [];
            $submitted_rows = isset($day['rows']) && is_array($day['rows']) ? $day['rows'] : [];
            foreach ($submitted_rows as $row)
            {
                if (!is_array($row)) continue;

                $rows[] = [
                    'start' => $this->text($row['start'] ?? ''),
                    'end' => $this->text($row['end'] ?? ''),
                    'title' => $this->text($row['title'] ?? ''),
                    'description' => $this->html($row['description'] ?? ''),
                ];
            }

            $cleaned[] = [
                'title' => $this->text($day['title'] ?? ''),
                'rows' => $rows,
            ];
        }

        return $cleaned;
    }

    /**
     * @param mixed $value
     */
    private function text($value): string
    {
        return is_scalar($value) ? sanitize_text_field((string) $value) : '';
    }

    /**
     * @param mixed $value
     */
    private function html($value): string
    {
        return is_scalar($value) ? wp_kses_post((string) $value) : '';
    }
}
