<?php
namespace DayTidy\Reports;

class CsvExporter
{
    /**
     * @param array<int, array<string, string|int|float>> $rows
     * @param string[] $columns
     * @return string
     */
    public function content(array $rows, array $columns): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp is an in-memory stream and does not write to the filesystem.
        $stream = fopen('php://temp', 'r+');
        if (!$stream) return '';

        fputcsv($stream, $columns, ',', '"', '');

        foreach ($rows as $row)
        {
            $values = [];
            foreach ($columns as $column)
            {
                $values[] = $this->cell(isset($row[$column]) ? (string) $row[$column] : '');
            }

            fputcsv($stream, $values, ',', '"', '');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- This closes the in-memory php://temp stream.
        fclose($stream);

        return is_string($content) ? $content : '';
    }

    /**
     * @param array<int, array<string, string|int|float>> $rows
     * @param string[] $columns
     */
    public function download(string $filename, array $rows, array $columns): void
    {
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
        header('X-Content-Type-Options: nosniff');

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV downloads must be served as raw RFC 4180 content, not HTML.
        echo $this->content($rows, $columns);
        exit;
    }

    private function cell(string $value): string
    {
        if ($value === '') return '';

        return preg_match('/^\s*[=+\-@]/', $value) || preg_match('/^[\t\r\n]/', $value) ? "'" . $value : $value;
    }
}
