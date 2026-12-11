<?php

declare(strict_types=1);

namespace Support\Helpers;

use RuntimeException;
use Support\Testing\FilamentResourceTester;

/**
 * Registers a shared set of smoke tests for a Filament resource. Expects the enclosing test file's
 * beforeEach() to have set $this->tester to a configured Support\Testing\FilamentResourceTester.
 */
function resourceTester(mixed $tester): FilamentResourceTester
{
    return $tester instanceof FilamentResourceTester ? $tester : throw new RuntimeException('Set $this->tester to a FilamentResourceTester.');
}

function testFilamentResource(): void
{
    it('loads the index page', function (): void {
        resourceTester($this->tester)->assertIndexPageLoads();
    });

    it('loads the create page, if the resource has one', function (): void {
        resourceTester($this->tester)->assertCreatePageWorksIfAvailable();
    });

    it('loads the edit page, if the resource has one', function (): void {
        resourceTester($this->tester)->assertEditPageWorksIfAvailable();
    });

    it('loads the view page, if the resource has one', function (): void {
        resourceTester($this->tester)->assertViewPageWorksIfAvailable();
    });
}
