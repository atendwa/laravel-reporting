<?php

declare(strict_types=1);

namespace Support\Testing;

use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Assert as PHPUnit;
use PHPUnit\Framework\ExpectationFailedException;
use RuntimeException;

/**
 * Generic smoke tests for a Filament resource: exercises whichever of the index/create/edit/view
 * pages the resource actually registers, using its factory to seed and locate records.
 */
final readonly class FilamentResourceTester
{
    /**
     * @param  class-string<resource>  $resourceClass
     * @param  class-string<Factory<covariant Model>>  $factoryClass
     */
    public function __construct(
        public string $resourceClass,
        public string $factoryClass,
        public string $searchAttribute,
        public bool $testSearch = true,
    ) {}

    /**
     * @throws RuntimeException
     */
    public function assertIndexPageLoads(): void
    {
        $record = $this->factoryClass::new()->createOne();

        $component = Livewire::test($this->indexPageClass())->assertSuccessful();

        if ($this->testSearch) {
            $component->assertSee($record->getAttribute($this->searchAttribute));
        }
    }

    /**
     * @throws ExpectationFailedException
     * @throws RuntimeException
     */
    public function assertCreatePageWorksIfAvailable(): void
    {
        if (! $this->resourceClass::hasPage('create')) {
            PHPUnit::assertFalse(
                $this->resourceClass::hasPage('create'),
                'The resource offers no create page.',
            );

            return;
        }

        Livewire::test($this->createPageClass())->assertSuccessful();
    }

    /**
     * @throws ExpectationFailedException
     * @throws RuntimeException
     */
    public function assertEditPageWorksIfAvailable(): void
    {
        if (! $this->resourceClass::hasPage('edit')) {
            PHPUnit::assertFalse(
                $this->resourceClass::hasPage('edit'),
                'The resource offers no edit page.',
            );

            return;
        }

        $record = $this->factoryClass::new()->createOne();

        Livewire::test($this->editPageClass(), ['record' => $record->getKey()])->assertSuccessful();
    }

    /**
     * @throws ExpectationFailedException
     * @throws RuntimeException
     */
    public function assertViewPageWorksIfAvailable(): void
    {
        if (! $this->resourceClass::hasPage('view')) {
            PHPUnit::assertFalse(
                $this->resourceClass::hasPage('view'),
                'The resource offers no view page.',
            );

            return;
        }

        $record = $this->factoryClass::new()->createOne();

        Livewire::test($this->viewPageClass(), ['record' => $record->getKey()])->assertSuccessful();
    }

    /**
     * @return class-string
     */
    private function indexPageClass(): string
    {
        $page = $this->resourceClass::getPages()['index']->getPage();

        return class_exists($page) ? $page : throw new RuntimeException($page . ' does not exist.');
    }

    /**
     * @return class-string
     */
    private function createPageClass(): string
    {
        $page = $this->resourceClass::getPages()['create']->getPage();

        return class_exists($page) ? $page : throw new RuntimeException($page . ' does not exist.');
    }

    /**
     * @return class-string
     */
    private function editPageClass(): string
    {
        $page = $this->resourceClass::getPages()['edit']->getPage();

        return class_exists($page) ? $page : throw new RuntimeException($page . ' does not exist.');
    }

    /**
     * @return class-string
     */
    private function viewPageClass(): string
    {
        $page = $this->resourceClass::getPages()['view']->getPage();

        return class_exists($page) ? $page : throw new RuntimeException($page . ' does not exist.');
    }
}
