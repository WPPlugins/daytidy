<?php
namespace DayTidy\Db;

use DayTidy\Db;
use RuntimeException;

class Schema
{
    private Db $db;

    public function __construct(Db $db)
    {
        $this->db = $db;
    }

    /**
     * @param string|string[] $queries
     */
    public function dbDelta($queries, string $context): void
    {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $this->clearLastError();
        \dbDelta($queries);
        $this->assertNoDatabaseError($context);
    }

    public function query(string $query, string $context): void
    {
        $this->clearLastError();

        $result = $this->db->query($query);

        if ($result === false)
        {
            $this->throwDatabaseError($context);
        }

        $this->assertNoDatabaseError($context);
    }

    public function assertTableExists(string $table, string $context): void
    {
        $this->clearLastError();
        $found = $this->db->getVar($this->db->prepare('SHOW TABLES LIKE %s', $table));
        $this->assertNoDatabaseError($context);

        if ($found !== $table)
        {
            // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- These are diagnostic database schema exceptions, not rendered HTML.
            throw new RuntimeException(sprintf(
                'DayTidy database schema setup failed while %s: table `%s` was not created.',
                $context,
                $table
            ));
            // phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    /**
     * @param string[] $columns
     */
    public function assertColumnsExist(string $table, array $columns, string $context): void
    {
        $existing = $this->columnNames($table);

        foreach ($columns as $column)
        {
            if (isset($existing[$column])) continue;

            // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- These are diagnostic database schema exceptions, not rendered HTML.
            throw new RuntimeException(sprintf(
                'DayTidy database schema setup failed while %s: column `%s`.`%s` is missing.',
                $context,
                $table,
                $column
            ));
            // phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    /**
     * @param string[] $indexes
     */
    public function assertIndexesExist(string $table, array $indexes, string $context): void
    {
        $existing = $this->indexNames($table);

        foreach ($indexes as $index)
        {
            if (isset($existing[$index])) continue;

            // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- These are diagnostic database schema exceptions, not rendered HTML.
            throw new RuntimeException(sprintf(
                'DayTidy database schema setup failed while %s: index `%s`.`%s` is missing.',
                $context,
                $table,
                $index
            ));
            // phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    /**
     * @return array<string, bool>
     */
    public function columnNames(string $table): array
    {
        $columns = [];

        $this->clearLastError();
        $rows = $this->db->getResults("SHOW COLUMNS FROM `$table`");
        $this->assertNoDatabaseError("reading columns from $table");

        foreach ($rows as $row)
        {
            $name = (string) ($row->Field ?? '');
            if ($name !== '') $columns[$name] = true;
        }

        return $columns;
    }

    /**
     * @return array<string, bool>
     */
    public function indexNames(string $table): array
    {
        $indexes = [];

        $this->clearLastError();
        $rows = $this->db->getResults("SHOW INDEX FROM `$table`");
        $this->assertNoDatabaseError("reading indexes from $table");

        foreach ($rows as $row)
        {
            $name = (string) ($row->Key_name ?? '');
            if ($name !== '') $indexes[$name] = true;
        }

        return $indexes;
    }

    private function clearLastError(): void
    {
        $this->db->wpdb()->last_error = '';
    }

    private function assertNoDatabaseError(string $context): void
    {
        if ((string) $this->db->wpdb()->last_error === '') return;

        $this->throwDatabaseError($context);
    }

    private function throwDatabaseError(string $context): void
    {
        $error = (string) $this->db->wpdb()->last_error;
        if ($error === '') $error = 'The database query returned false.';

        // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- This is diagnostic database schema exception text, not rendered HTML.
        throw new RuntimeException(sprintf(
            'DayTidy database schema setup failed while %s: %s',
            $context,
            $error
        ));
        // phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

}
