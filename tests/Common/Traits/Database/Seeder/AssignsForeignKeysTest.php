<?php

namespace Tests\Common\Traits\Database\Seeder;

use Nails\Common\Console\Seed\Model;
use Nails\Common\Helper\Form;
use Nails\Common\Traits\Database\Seeder\AssignsForeignKeys;
use Nails\Common\Traits\Database\Seeder\FillsToCount;
use RuntimeException;
use Tests\Fixture\Seed\SeederTestCase;
use Tests\Fixture\Seed\Store;

class AssignsForeignKeysTest extends SeederTestCase
{
    public function testForeignKeysResolveToExistingRows(): void
    {
        $authorIds    = $this->fill($this->registerModel('Author'), 3);
        $publisherIds = $this->fill($this->registerModel('Publisher'), 2);
        $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);

        $this->seeder()->execute();

        $this->assertCount(4, Store::rows('book'));
        foreach (Store::rows('book') as $book) {
            $this->assertContains($book['author_id'], $authorIds);
            $this->assertContains($book['publisher_id'], $publisherIds);
        }
    }

    // --------------------------------------------------------------------------

    public function testAnEmptyParentTableThrows(): void
    {
        $this->registerModel('Author');
        $this->fill($this->registerModel('Publisher'), 2);
        $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);

        $seeder = $this->seeder();

        try {
            $seeder->execute();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertSame(
                sprintf('%s needs a Author row before it can seed author_id', $seeder::class),
                $e->getMessage()
            );
        }

        $this->assertCount(0, Store::rows('book'));
    }

    // --------------------------------------------------------------------------

    public function testModelProviderLoadsAParentFromAnotherComponent(): void
    {
        $authorIds = $this->fill($this->registerModel('Author', [], 'vendor/module-author'), 2);
        $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);

        $seeder = new class($this->database()) extends Model {
            use AssignsForeignKeys;
            use FillsToCount;

            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 3;

            protected function foreignKeys(): array
            {
                return [
                    'author_id' => 'Author',
                ];
            }

            protected function modelProvider(string $model): string
            {
                return 'vendor/module-author';
            }

            protected function generate(array $aFields): array
            {
                return $this->applyForeignKeys(parent::generate($aFields));
            }
        };

        $seeder->execute();

        foreach (Store::rows('book') as $book) {
            $this->assertContains($book['author_id'], $authorIds);
        }
    }

    // --------------------------------------------------------------------------

    private function seeder(): Model
    {
        return new class($this->database()) extends Model {
            use AssignsForeignKeys;
            use FillsToCount;

            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 4;

            protected function foreignKeys(): array
            {
                return [
                    'author_id'    => 'Author',
                    'publisher_id' => 'Publisher',
                ];
            }

            protected function generate(array $aFields): array
            {
                return $this->applyForeignKeys(parent::generate($aFields));
            }
        };
    }
}
