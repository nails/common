<?php

namespace Tests\Common\Traits\Database\Seeder;

use Nails\Common\Console\Seed\Model;
use Nails\Common\Traits\Database\Seeder\AssignsForeignKeys;
use Nails\Common\Traits\Database\Seeder\LinksRecords;
use RuntimeException;
use Tests\Fixture\Seed\SeederTestCase;
use Tests\Fixture\Seed\Store;

class LinksRecordsTest extends SeederTestCase
{
    public function testPivotRowsLinkExistingRecords(): void
    {
        $bookIds   = $this->fill($this->registerModel('Book'), 3);
        $authorIds = $this->fill($this->registerModel('Author'), 2);
        $pivot     = $this->registerModel('BookAuthor');

        $this->seeder()->execute();

        $this->assertCount(4, Store::rows('bookauthor'));
        $this->assertSame(0, $pivot->createCalls);
        foreach (Store::rows('bookauthor') as $row) {
            $this->assertContains($row['book_id'], $bookIds);
            $this->assertContains($row['author_id'], $authorIds);
            $this->assertNotEmpty($row['created']);
            $this->assertSame($row['created'], $row['modified']);
        }
    }

    // --------------------------------------------------------------------------

    public function testOnlyTheShortfallIsLinkedAndASecondRunLinksNothing(): void
    {
        $this->fill($this->registerModel('Book'), 3);
        $this->fill($this->registerModel('Author'), 2);
        $this->fill($this->registerModel('BookAuthor'), 1);

        $seeder = $this->seeder();
        $seeder->execute();
        $seeder->execute();

        $this->assertCount(4, Store::rows('bookauthor'));
    }

    // --------------------------------------------------------------------------

    public function testASeederUsingOnlyLinksRecordsResolvesItsForeignKeys(): void
    {
        $bookIds   = $this->fill($this->registerModel('Book'), 3);
        $authorIds = $this->fill($this->registerModel('Author'), 2);
        $this->registerModel('BookAuthor');

        $seeder = new class($this->database()) extends Model {
            use LinksRecords;

            const CONFIG_MODEL_NAME   = 'BookAuthor';
            const CONFIG_NUM_PER_SEED = 4;

            protected function foreignKeys(): array
            {
                return [
                    'book_id'   => 'Book',
                    'author_id' => 'Author',
                ];
            }
        };

        $seeder->execute();

        $this->assertCount(4, Store::rows('bookauthor'));
        foreach (Store::rows('bookauthor') as $row) {
            $this->assertContains($row['book_id'], $bookIds);
            $this->assertContains($row['author_id'], $authorIds);
        }
    }

    // --------------------------------------------------------------------------

    public function testASeederImportingBothTraitsStillSeeds(): void
    {
        $bookIds   = $this->fill($this->registerModel('Book'), 3);
        $authorIds = $this->fill($this->registerModel('Author'), 2);
        $this->registerModel('BookAuthor');

        $this->seeder()->execute();

        $this->assertCount(4, Store::rows('bookauthor'));
        foreach (Store::rows('bookauthor') as $row) {
            $this->assertContains($row['book_id'], $bookIds);
            $this->assertContains($row['author_id'], $authorIds);
        }
    }

    // --------------------------------------------------------------------------

    public function testASeederCanOverrideApplyForeignKeysAndCallTheTraitThroughAnAlias(): void
    {
        $this->fill($this->registerModel('Book'), 3);
        $this->fill($this->registerModel('Author'), 2);
        $this->registerModel('BookAuthor');

        $seeder = new class($this->database()) extends Model {
            use LinksRecords {
                applyForeignKeys as assignForeignKeys;
            }

            const CONFIG_MODEL_NAME   = 'BookAuthor';
            const CONFIG_NUM_PER_SEED = 4;

            protected function foreignKeys(): array
            {
                return [
                    'book_id'   => 'Book',
                    'author_id' => 'Author',
                ];
            }

            protected function applyForeignKeys(array $row): array
            {
                $row             = $this->assignForeignKeys($row);
                $row['position'] = 1;

                return $row;
            }
        };

        $seeder->execute();

        $this->assertCount(4, Store::rows('bookauthor'));
        foreach (Store::rows('bookauthor') as $row) {
            $this->assertSame(1, $row['position']);
            $this->assertArrayHasKey($row['book_id'], Store::rows('book'));
            $this->assertArrayHasKey($row['author_id'], Store::rows('author'));
        }
    }

    // --------------------------------------------------------------------------

    public function testAnEmptyParentTableThrows(): void
    {
        $this->fill($this->registerModel('Book'), 3);
        $this->registerModel('Author');
        $this->registerModel('BookAuthor');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('needs a Author row before it can seed author_id');

        $this->seeder()->execute();
    }

    // --------------------------------------------------------------------------

    private function seeder(): Model
    {
        return new class($this->database()) extends Model {
            use AssignsForeignKeys;
            use LinksRecords;

            const CONFIG_MODEL_NAME   = 'BookAuthor';
            const CONFIG_NUM_PER_SEED = 4;

            protected function foreignKeys(): array
            {
                return [
                    'book_id'   => 'Book',
                    'author_id' => 'Author',
                ];
            }
        };
    }
}
