<?php

namespace Tests\Fixture\Seed;

/**
 * Class Store
 *
 * In-memory tables shared by the seeder test doubles. Call reset() in setUp()
 * so that rows do not leak between tests.
 *
 * @package Tests\Fixture\Seed
 */
class Store
{
    /**
     * Rows keyed by table name, then by ID
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    private static array $tables = [];

    // --------------------------------------------------------------------------

    /**
     * Discards every table
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$tables = [];
    }

    // --------------------------------------------------------------------------

    /**
     * Inserts a row and returns its ID
     *
     * @param string               $table The table to insert into
     * @param array<string, mixed> $row   The row to insert
     *
     * @return int
     */
    public static function insert(string $table, array $row): int
    {
        $id                        = count(self::$tables[$table] ?? []) + 1;
        self::$tables[$table][$id] = array_merge(['id' => $id], $row);

        return $id;
    }

    // --------------------------------------------------------------------------

    /**
     * Returns every row in a table
     *
     * @param string $table The table to read
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rows(string $table): array
    {
        return self::$tables[$table] ?? [];
    }
}
