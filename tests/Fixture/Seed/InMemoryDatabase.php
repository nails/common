<?php

namespace Tests\Fixture\Seed;

/**
 * Class InMemoryDatabase
 *
 * Stands in for the Database service, writing rows to Store.
 *
 * @package Tests\Fixture\Seed
 */
class InMemoryDatabase
{
    /**
     * Mirrors Database::reset_query()
     *
     * @return void
     */
    public function reset_query(): void
    {
    }

    // --------------------------------------------------------------------------

    /**
     * Mirrors Database::insert()
     *
     * @param string               $table The table to insert into
     * @param array<string, mixed> $row   The row to insert
     *
     * @return bool
     */
    public function insert(string $table, array $row): bool
    {
        Store::insert($table, $row);

        return true;
    }
}
