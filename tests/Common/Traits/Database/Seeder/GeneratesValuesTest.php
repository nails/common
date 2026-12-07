<?php

namespace Tests\Common\Traits\Database\Seeder;

use Nails\Common\Console\Seed\Model;
use Nails\Common\Helper\Form;
use Nails\Common\Traits\Database\Seeder\AssignsForeignKeys;
use Nails\Common\Traits\Database\Seeder\FillsToCount;
use Nails\Common\Traits\Database\Seeder\GeneratesValues;
use Tests\Fixture\Seed\SeederTestCase;
use Tests\Fixture\Seed\Store;

class GeneratesValuesTest extends SeederTestCase
{
    private const FIELDS = [
        'label'          => Form::FIELD_TEXT,
        'author_id'      => Form::FIELD_NUMBER,
        'legacy_id'      => Form::FIELD_NUMBER,
        'tag_ids'        => Form::FIELD_TEXT,
        'password_hash'  => Form::FIELD_TEXT,
        'contact_email'  => Form::FIELD_TEXT,
        'telephone'      => Form::FIELD_TEXT,
        'settings'       => Form::FIELD_JSON,
        'date_expire'    => Form::FIELD_DATE,
        'date_published' => Form::FIELD_DATETIME,
        'excerpt'        => Form::FIELD_TEXT,
        'is_published'   => Form::FIELD_BOOLEAN,
    ];

    // --------------------------------------------------------------------------

    public function testDefaultsProduceASaveableRow(): void
    {
        $authorIds = $this->fill($this->registerModel('Author'), 2);
        $this->registerModel('Book', self::FIELDS);

        $seeder = new class($this->database()) extends Model {
            use AssignsForeignKeys;
            use FillsToCount;
            use GeneratesValues;

            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 3;

            protected function foreignKeys(): array
            {
                return [
                    'author_id' => 'Author',
                ];
            }
        };

        $seeder->execute();

        $this->assertCount(3, Store::rows('book'));
        foreach (Store::rows('book') as $book) {
            $this->assertContains($book['author_id'], $authorIds);
            $this->assertNull($book['legacy_id']);
            $this->assertNull($book['tag_ids']);
            $this->assertNull($book['password_hash']);
            $this->assertNull($book['settings']);
            $this->assertStringEndsWith('@example.com', $book['contact_email']);
            $this->assertMatchesRegularExpression('/^\d{10}$/', $book['telephone']);
            $this->assertGreaterThanOrEqual(date('Y-m-d'), $book['date_expire']);
            $this->assertLessThanOrEqual(date('Y-m-d H:i:s'), $book['date_published']);
            $this->assertStringEndsWith('.', $book['excerpt']);
            $this->assertTrue($book['is_published']);
        }
    }

    // --------------------------------------------------------------------------

    public function testHooksOverrideTheGeneratedValues(): void
    {
        $this->fill($this->registerModel('Author'), 1);
        $this->registerModel('Book', self::FIELDS);

        $seeder = new class($this->database()) extends Model {
            use AssignsForeignKeys;
            use FillsToCount;
            use GeneratesValues;

            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 3;

            protected function foreignKeys(): array
            {
                return [
                    'author_id' => 'Author',
                ];
            }

            protected function label(): string
            {
                return $this->nextItem(['Emma', 'Persuasion']);
            }

            protected function telephone(): string
            {
                return '+44 20 7946 0000';
            }

            protected function jsonValue(string $key): ?string
            {
                return json_encode(['column' => $key]);
            }

            protected function adjustRow(array $data): array
            {
                $data['legacy_id'] = 42;

                return $data;
            }
        };

        $seeder->execute();

        $books = array_values(Store::rows('book'));
        $this->assertSame(['Emma', 'Persuasion', 'Emma'], array_column($books, 'label'));
        foreach ($books as $book) {
            $this->assertSame('+44 20 7946 0000', $book['telephone']);
            $this->assertSame('{"column":"settings"}', $book['settings']);
            $this->assertSame(42, $book['legacy_id']);
        }
    }
}
