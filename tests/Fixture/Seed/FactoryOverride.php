<?php

namespace Tests\Fixture\Seed;

use Nails\Common\Model\Base;
use Nails\Factory;
use ReflectionProperty;

/**
 * Class FactoryOverride
 *
 * Places test doubles in the Factory's loaded items, so that Factory::model()
 * and Factory::service() return them. Call restore() in tearDown().
 *
 * @package Tests\Fixture\Seed
 */
class FactoryOverride
{
    /**
     * The Factory's loaded items before the first override
     *
     * @var array<string, array<string, object>>|null
     */
    private static ?array $original = null;

    // --------------------------------------------------------------------------

    /**
     * Returns $model from Factory::model($name, $provider)
     *
     * @param string $name     The model name
     * @param string $provider The model's provider
     * @param Base   $model    The model to return
     *
     * @return void
     */
    public static function model(string $name, string $provider, Base $model): void
    {
        self::set(Factory::TYPE_MODEL, sprintf('%s::%s', $provider, $name), $model);
    }

    // --------------------------------------------------------------------------

    /**
     * Returns $service from Factory::service($name)
     *
     * @param string $name    The service name
     * @param object $service The service to return
     *
     * @return void
     */
    public static function service(string $name, object $service): void
    {
        self::set(Factory::TYPE_SERVICE, sprintf('::%s', $name), $service);
    }

    // --------------------------------------------------------------------------

    /**
     * Puts back the Factory's loaded items as they were before any override
     *
     * @return void
     */
    public static function restore(): void
    {
        if (self::$original !== null) {
            self::property()->setValue(null, self::$original);
            self::$original = null;
        }
    }

    // --------------------------------------------------------------------------

    /**
     * Sets a loaded item
     *
     * @param string $type The item type
     * @param string $key  The tracker key
     * @param object $item The item
     *
     * @return void
     */
    private static function set(string $type, string $key, object $item): void
    {
        $property = self::property();
        $items    = $property->getValue();

        if (self::$original === null) {
            self::$original = $items;
        }

        $items[$type][$key] = $item;
        $property->setValue(null, $items);
    }

    // --------------------------------------------------------------------------

    /**
     * Returns the Factory's loaded items property
     *
     * @return ReflectionProperty
     */
    private static function property(): ReflectionProperty
    {
        return new ReflectionProperty(Factory::class, 'aLoadedItems');
    }
}
