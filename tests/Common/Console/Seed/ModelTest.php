<?php

namespace Tests\Common\Console\Seed;

use Nails\Common\Console\Seed\Model;
use Nails\Common\Exception\NailsException;
use Nails\Common\Helper\Form;
use Nails\Common\Model\Base;
use Tests\Fixture\Seed\FactoryOverride;
use Tests\Fixture\Seed\InMemoryModel;
use Tests\Fixture\Seed\SeederTestCase;
use Tests\Fixture\Seed\Store;

class ModelTest extends SeederTestCase
{
    public function testExecuteCreatesAFullBatchOnEveryRun(): void
    {
        $model  = $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $seeder = new class($this->database()) extends Model {
            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 3;
        };

        $seeder->execute();
        $seeder->execute();

        $this->assertCount(6, Store::rows('book'));
        $this->assertSame(6, $model->createCalls);
    }

    // --------------------------------------------------------------------------

    public function testExecuteCreatesNonLocalisedRecordsWithTheDataOnly(): void
    {
        $model  = $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $seeder = new class($this->database()) extends Model {
            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 2;
        };

        $seeder->execute();

        foreach ($model->createArguments as $arguments) {
            $this->assertCount(1, $arguments);
            $this->assertArrayHasKey('label', $arguments[0]);
        }
    }

    // --------------------------------------------------------------------------

    public function testExecuteSkipsIgnoredFields(): void
    {
        $this->registerModel('Book', ['id' => Form::FIELD_NUMBER, 'label' => Form::FIELD_TEXT]);
        $seeder = new class($this->database()) extends Model {
            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 1;
        };

        $seeder->execute();

        $this->assertSame(['id', 'label'], array_keys(Store::rows('book')[1]));
        $this->assertSame(1, Store::rows('book')[1]['id']);
    }

    // --------------------------------------------------------------------------

    public function testExecuteThrowsWhenCreateFails(): void
    {
        $model = new class('book') extends InMemoryModel {
            public function create(array $aData = [], $bReturnObject = false)
            {
                $this->setError('Label is required');

                return null;
            }
        };
        FactoryOverride::model('Book', 'app', $model);

        $seeder = new class($this->database()) extends Model {
            const CONFIG_MODEL_NAME = 'Book';
        };

        $this->expectException(NailsException::class);
        $this->expectExceptionMessage('Failed to create item. Label is required');

        $seeder->execute();
    }

    // --------------------------------------------------------------------------

    public function testCreateRecordCanWriteAParentRowAndItsTranslations(): void
    {
        $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $seeder = new class($this->database()) extends Model {
            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 2;

            protected function createRecord(Base $model, array $data): void
            {
                $id = $model->create([]);
                foreach (['en', 'de'] as $language) {
                    Store::insert('book_translation', [
                        'book_id'  => $id,
                        'language' => $language,
                        'label'    => $data['label'],
                    ]);
                }
            }
        };

        $seeder->execute();

        $this->assertCount(2, Store::rows('book'));
        $this->assertCount(4, Store::rows('book_translation'));
        foreach (Store::rows('book_translation') as $translation) {
            $this->assertArrayHasKey($translation['book_id'], Store::rows('book'));
        }
    }
}
