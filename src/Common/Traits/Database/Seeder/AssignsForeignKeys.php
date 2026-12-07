<?php

namespace Nails\Common\Traits\Database\Seeder;

use Nails\Common\Exception\FactoryException;
use Nails\Common\Exception\ModelException;
use RuntimeException;

/**
 * Trait AssignsForeignKeys
 *
 * Points foreign keys at rows which already exist. Each column returned by
 * foreignKeys() is set to randomId() of the named model. Override
 * modelProvider() when that model is provided by another component; the
 * provider is that component's Constants::MODULE_SLUG.
 *
 * @package Nails\Common\Traits\Database\Seeder
 */
trait AssignsForeignKeys
{
    abstract protected function randomId(string $sModel, string $sProvider, array $aData = []): ?int;

    // --------------------------------------------------------------------------

    /**
     * Returns the foreign keys to assign
     *
     * @return array<string, string> Model names keyed by column
     */
    protected function foreignKeys(): array
    {
        return [];
    }

    // --------------------------------------------------------------------------

    /**
     * Returns the component which provides a model; defaults to this seeder's provider
     *
     * @param string $model The model name, as returned by foreignKeys()
     *
     * @return string
     */
    protected function modelProvider(string $model): string
    {
        $provider = static::CONFIG_MODEL_PROVIDER;

        return is_string($provider) && $provider !== '' ? $provider : 'app';
    }

    // --------------------------------------------------------------------------

    /**
     * Sets each foreign key column to the ID of an existing row
     *
     * @param array<string, mixed> $row The row being seeded
     *
     * @return array<string, mixed>
     * @throws FactoryException
     * @throws ModelException
     * @throws RuntimeException When a parent model has no rows
     */
    protected function applyForeignKeys(array $row): array
    {
        foreach ($this->foreignKeys() as $column => $model) {
            $id = $this->randomId($model, $this->modelProvider($model));
            if ($id === null) {
                throw new RuntimeException(sprintf(
                    '%s needs a %s row before it can seed %s',
                    static::class,
                    $model,
                    $column
                ));
            }
            $row[$column] = $id;
        }

        return $row;
    }
}
