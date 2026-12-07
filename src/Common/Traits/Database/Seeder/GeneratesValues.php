<?php

namespace Nails\Common\Traits\Database\Seeder;

use Nails\Common\Exception\FactoryException;
use Nails\Common\Exception\ModelException;
use Nails\Common\Factory\Model\Field;
use Nails\Common\Helper\Form;

/**
 * Trait GeneratesValues
 *
 * For use with Nails\Common\Console\Seed\Model and AssignsForeignKeys. Turns
 * the Model seeder's type-based values into values a record can be saved with:
 * unused keys are cleared, foreign keys are assigned, and dates, email
 * addresses and telephone numbers are generated from the column name.
 *
 * Override label() for a fixed title, telephone() for a local phone format,
 * jsonValue() for a JSON column, and adjustRow() for anything else.
 *
 * @package Nails\Common\Traits\Database\Seeder
 */
trait GeneratesValues
{
    /**
     * The next position in each seeder's nextItem() list
     *
     * @var array<string, int>
     */
    private static array $itemCursors = [];

    // --------------------------------------------------------------------------

    abstract protected function foreignKeys(): array;

    abstract protected function applyForeignKeys(array $row): array;

    // --------------------------------------------------------------------------

    /**
     * Returns the label for the row being seeded; an empty string keeps the generated label
     *
     * @return string
     */
    protected function label(): string
    {
        return '';
    }

    // --------------------------------------------------------------------------

    /**
     * Walks a list in order, so a seeder of N rows uses N distinct values
     *
     * @param string[] $items The values to walk
     *
     * @return string
     */
    protected function nextItem(array $items): string
    {
        $key                     = static::class;
        $cursor                  = self::$itemCursors[$key] ?? 0;
        self::$itemCursors[$key] = $cursor + 1;

        return $items[$cursor % count($items)];
    }

    // --------------------------------------------------------------------------

    /**
     * Generates a new item
     *
     * @param Field[] $fields The fields to generate
     *
     * @return array<string, mixed>
     * @throws FactoryException
     * @throws ModelException
     */
    protected function generate(array $fields): array
    {
        /** @var array<string, mixed> $data */
        $data = parent::generate($fields);
        $data = $this->clearUnusedColumns($data);
        $data = $this->applyForeignKeys($data);
        $data = $this->normaliseValues($data, $fields);

        return $this->adjustRow($data);
    }

    // --------------------------------------------------------------------------

    /**
     * Makes final, seeder-specific changes to a generated row
     *
     * @param array<string, mixed> $data The generated row
     *
     * @return array<string, mixed>
     */
    protected function adjustRow(array $data): array
    {
        return $data;
    }

    // --------------------------------------------------------------------------

    /**
     * Returns a telephone number for telephone, phone and mobile columns
     *
     * @return string
     */
    protected function telephone(): string
    {
        return sprintf('%010d', $this->randomInteger(0, 9999999999));
    }

    // --------------------------------------------------------------------------

    /**
     * Returns JSON for a JSON column, or null to leave the column empty
     *
     * @param string $key The column name
     *
     * @return string|null
     */
    protected function jsonValue(string $key): ?string
    {
        return null;
    }

    // --------------------------------------------------------------------------

    /**
     * Whether a date column should hold a date in the future
     *
     * @param string $key The column name
     *
     * @return bool
     */
    protected function isFutureDateKey(string $key): bool
    {
        return (bool) preg_match('/expire|end|deadline|renew/', $key);
    }

    // --------------------------------------------------------------------------

    /**
     * Nulls ID, hash and user columns which the seeder does not assign
     *
     * @param array<string, mixed> $data The generated row
     *
     * @return array<string, mixed>
     */
    protected function clearUnusedColumns(array $data): array
    {
        foreach (array_keys($data) as $key) {
            $unusedId = str_ends_with($key, '_id') && !array_key_exists($key, $this->foreignKeys());
            if ($unusedId || str_ends_with($key, '_ids') || str_ends_with($key, '_hash') || str_ends_with($key, '_by')) {
                $data[$key] = null;
            }
        }

        return $data;
    }

    // --------------------------------------------------------------------------

    /**
     * Replaces type-based values with values suited to each column
     *
     * @param array<string, mixed> $data   The generated row
     * @param Field[]              $fields The fields the row was generated from
     *
     * @return array<string, mixed>
     * @throws FactoryException
     */
    protected function normaliseValues(array $data, array $fields): array
    {
        $types = [];
        foreach ($fields as $field) {
            $types[(string) preg_replace('/\[\]$/', '', $field->key)] = $field->type;
        }

        if (array_key_exists('label', $data)) {
            $label = $this->label();
            if ($label !== '') {
                $data['label'] = $label;
            }
        }

        foreach ($data as $key => $value) {
            if (!is_string($key)) {
                continue;
            }

            $type = $types[$key] ?? null;
            if ($type === Form::FIELD_JSON) {
                $data[$key] = $this->jsonValue($key);
            } elseif ($type === Form::FIELD_DATE) {
                $data[$key] = $this->isFutureDateKey($key) ? $this->randomFutureDate() : $this->randomPastDate();
            } elseif ($type === Form::FIELD_DATETIME) {
                $data[$key] = $this->isFutureDateKey($key) ? $this->randomFutureDateTime() : $this->randomPastDateTime();
            } elseif ($key === 'email' || $key === 'email_address' || str_ends_with($key, '_email') || str_ends_with($key, '_email_address')) {
                $data[$key] = $this->email();
            } elseif ($key === 'telephone' || $key === 'phone' || $key === 'mobile' || str_ends_with($key, '_telephone') || str_ends_with($key, '_phone')) {
                $data[$key] = $this->telephone();
            } elseif ($key === 'excerpt') {
                $data[$key] = $this->loremSentence();
            }
        }

        if (array_key_exists('is_published', $data)) {
            $data['is_published'] = true;
        }

        return $data;
    }
}
