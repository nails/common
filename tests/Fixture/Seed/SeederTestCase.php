<?php

namespace Tests\Fixture\Seed;

use Nails\Common\Service\PDODatabase;
use PHPUnit\Framework\TestCase;

/**
 * Class SeederTestCase
 *
 * Base for tests which execute seeders against in-memory models.
 *
 * @package Tests\Fixture\Seed
 */
abstract class SeederTestCase extends TestCase
{
    protected function setUp(): void
    {
        Store::reset();
        FactoryOverride::service('Database', new InMemoryDatabase());
    }

    // --------------------------------------------------------------------------

    protected function tearDown(): void
    {
        FactoryOverride::restore();
        Store::reset();
    }

    // --------------------------------------------------------------------------

    /**
     * Registers an in-memory model with the Factory
     *
     * @param string                $name     The model name
     * @param array<string, string> $fields   Field types keyed by field name
     * @param string                $provider The model's provider
     *
     * @return InMemoryModel
     */
    protected function registerModel(string $name, array $fields = [], string $provider = 'app'): InMemoryModel
    {
        $model = new InMemoryModel(strtolower($name), $fields);
        FactoryOverride::model($name, $provider, $model);

        return $model;
    }

    // --------------------------------------------------------------------------

    /**
     * Inserts rows directly into a model's table
     *
     * @param InMemoryModel $model The model to fill
     * @param int           $count The number of rows to insert
     *
     * @return int[] The IDs of the inserted rows
     */
    protected function fill(InMemoryModel $model, int $count): array
    {
        $ids = [];
        for ($i = 0; $i < $count; $i++) {
            $ids[] = Store::insert($model->getTableName(), ['label' => sprintf('Row %d', $i + 1)]);
        }

        return $ids;
    }

    // --------------------------------------------------------------------------

    /**
     * Returns a database connection for a seeder's constructor
     *
     * @return PDODatabase
     */
    protected function database(): PDODatabase
    {
        return $this->createStub(PDODatabase::class);
    }
}
