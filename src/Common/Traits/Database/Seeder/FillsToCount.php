<?php

namespace Nails\Common\Traits\Database\Seeder;

use Nails\Common\Exception\FactoryException;
use Nails\Common\Exception\NailsException;
use Nails\Common\Model\Base;
use Nails\Factory;

/**
 * Trait FillsToCount
 *
 * For use with Nails\Common\Console\Seed\Model. Creates records only until
 * CONFIG_NUM_PER_SEED exist, so running the seeder again does not duplicate them.
 *
 * @package Nails\Common\Traits\Database\Seeder
 */
trait FillsToCount
{
    abstract protected function createRecords(Base $model, int $count): void;

    // --------------------------------------------------------------------------

    /**
     * Creates the records still needed to reach CONFIG_NUM_PER_SEED
     *
     * @return $this
     * @throws FactoryException
     * @throws NailsException
     */
    public function execute(): self
    {
        $model = Factory::model(static::CONFIG_MODEL_NAME, $this->modelProviderForSelf());

        $this->createRecords($model, static::CONFIG_NUM_PER_SEED - $model->countAll());

        return $this;
    }

    // --------------------------------------------------------------------------

    /**
     * Returns the provider for this seeder's own model; foreign keys use modelProvider()
     *
     * @return string
     */
    private function modelProviderForSelf(): string
    {
        $provider = static::CONFIG_MODEL_PROVIDER;

        return is_string($provider) && $provider !== '' ? $provider : 'app';
    }
}
