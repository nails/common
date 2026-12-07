<?php

namespace Tests\Common\Traits\Database\Seeder;

use Nails\Common\Console\Seed\Model;
use Nails\Common\Helper\Form;
use Nails\Common\Traits\Database\Seeder\FillsToCount;
use Tests\Fixture\Seed\SeederTestCase;
use Tests\Fixture\Seed\Store;

class FillsToCountTest extends SeederTestCase
{
    public function testExecuteCreatesOnlyTheShortfall(): void
    {
        $model = $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $this->fill($model, 2);

        $this->seeder()->execute();

        $this->assertCount(5, Store::rows('book'));
        $this->assertSame(3, $model->createCalls);
    }

    // --------------------------------------------------------------------------

    public function testASecondRunCreatesNothing(): void
    {
        $model  = $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $seeder = $this->seeder();

        $seeder->execute();
        $seeder->execute();

        $this->assertCount(5, Store::rows('book'));
        $this->assertSame(5, $model->createCalls);
    }

    // --------------------------------------------------------------------------

    public function testExecuteCreatesNothingWhenTheTableIsAlreadyFull(): void
    {
        $model = $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $this->fill($model, 7);

        $this->seeder()->execute();

        $this->assertCount(7, Store::rows('book'));
        $this->assertSame(0, $model->createCalls);
    }

    // --------------------------------------------------------------------------

    public function testAnEmptyProviderMeansTheApp(): void
    {
        $model  = $this->registerModel('Book', ['label' => Form::FIELD_TEXT]);
        $seeder = new class($this->database()) extends Model {
            use FillsToCount;

            const CONFIG_MODEL_NAME     = 'Book';
            const CONFIG_MODEL_PROVIDER = '';
            const CONFIG_NUM_PER_SEED   = 2;

            protected function generate(array $aFields): array
            {
                return ['label' => 'Book'];
            }
        };

        $seeder->execute();

        $this->assertSame(2, $model->createCalls);
    }

    // --------------------------------------------------------------------------

    private function seeder(): Model
    {
        return new class($this->database()) extends Model {
            use FillsToCount;

            const CONFIG_MODEL_NAME   = 'Book';
            const CONFIG_NUM_PER_SEED = 5;
        };
    }
}
