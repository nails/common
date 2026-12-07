<?php

namespace Nails\Common\Traits\Database\Seeder;

use Nails\Common\Exception\FactoryException;
use Nails\Common\Exception\ModelException;
use Nails\Common\Exception\NailsException;
use Nails\Common\Model\Base;
use Nails\Factory;

/**
 * Trait LinksRecords
 *
 * For use with Nails\Common\Console\Seed\Model. Fills a pivot (link) table
 * until CONFIG_NUM_PER_SEED rows exist. Each row holds only the foreign keys
 * from foreignKeys() and its timestamps.
 *
 * LinksRecords brings FillsToCount and AssignsForeignKeys with it, so a seeder
 * does not need to import them. Importing AssignsForeignKeys as well is
 * harmless. To customise the keys, alias the trait's method:
 * `use LinksRecords { applyForeignKeys as assignForeignKeys; }`.
 *
 * Rows are inserted directly: Model::create() formats the related records, and
 * those formatters can expect columns which are not loaded while seeding.
 *
 * @package Nails\Common\Traits\Database\Seeder
 */
trait LinksRecords
{
    use AssignsForeignKeys;
    use FillsToCount;

    // --------------------------------------------------------------------------

    /**
     * Generates a pivot row
     *
     * @param array $fields Unused; a pivot row holds only its foreign keys and timestamps
     *
     * @return array<string, mixed>
     * @throws FactoryException
     * @throws ModelException
     */
    protected function generate(array $fields): array
    {
        $now = date('Y-m-d H:i:s');

        return $this->applyForeignKeys([
            'created'  => $now,
            'modified' => $now,
        ]);
    }

    // --------------------------------------------------------------------------

    /**
     * Inserts a pivot row into the model's table
     *
     * @param Base                 $model The pivot model
     * @param array<string, mixed> $data  The row to insert
     *
     * @return void
     * @throws FactoryException
     * @throws ModelException
     * @throws NailsException
     */
    protected function createRecord(Base $model, array $data): void
    {
        $database = Factory::service('Database');
        $database->reset_query();

        if (!$database->insert($model->getTableName(), $data)) {
            throw new NailsException(sprintf(
                'Failed to seed %s',
                static::CONFIG_MODEL_NAME
            ));
        }
    }
}
