<?php

namespace Tests\Fixture\Seed;

use Nails\Common\Factory\Model\Field;
use Nails\Common\Model\Base;
use Nails\Common\Resource;

/**
 * Class InMemoryModel
 *
 * A model whose rows live in Store rather than a database, so that seeders
 * can be executed in unit tests.
 *
 * @package Tests\Fixture\Seed
 */
class InMemoryModel extends Base
{
    /**
     * The number of times create() has been called
     *
     * @var int
     */
    public int $createCalls = 0;

    /**
     * The arguments passed to each create() call
     *
     * @var array<int, mixed[]>
     */
    public array $createArguments = [];

    // --------------------------------------------------------------------------

    /**
     * InMemoryModel constructor.
     *
     * @param string                $tableName The table rows are stored in
     * @param array<string, string> $fields    Field types keyed by field name
     */
    public function __construct(private string $tableName, private array $fields = [])
    {
        parent::__construct();
    }

    // --------------------------------------------------------------------------

    /**
     * @inheritDoc
     */
    public function create(array $aData = [], $bReturnObject = false)
    {
        $this->createCalls++;
        $this->createArguments[] = func_get_args();

        return Store::insert($this->tableName, $aData);
    }

    // --------------------------------------------------------------------------

    /**
     * @inheritDoc
     */
    public function countAll(array $aData = [], bool $bIncludeDeleted = false): int
    {
        return count(Store::rows($this->tableName));
    }

    // --------------------------------------------------------------------------

    /**
     * @inheritDoc
     */
    public function getRandom(array $aData = [], int $iLimit = 1): array
    {
        $rows = Store::rows($this->tableName);
        if (empty($rows)) {
            return [];
        }

        return [new Resource($rows[array_rand($rows)])];
    }

    // --------------------------------------------------------------------------

    /**
     * @inheritDoc
     */
    public function describeFields($sTable = null)
    {
        $fields = [];
        foreach ($this->fields as $key => $type) {
            $field       = new Field();
            $field->key  = $key;
            $field->type = $type;
            $fields[]    = $field;
        }

        return $fields;
    }

    // --------------------------------------------------------------------------

    /**
     * @inheritDoc
     */
    public function getTableName(bool $bIncludeAlias = false): string
    {
        return $this->tableName;
    }

    // --------------------------------------------------------------------------

    /**
     * @inheritDoc
     */
    public function getColumnLabel(): ?string
    {
        return null;
    }
}
