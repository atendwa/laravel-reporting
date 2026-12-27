<?php

declare(strict_types=1);

use Atendwa\Reporting\Consts\CacheKeys;
use Atendwa\Reporting\Exceptions\GeneratorNotFoundException;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Services\GeneratorDiscovery;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

it('validates a valid generator class', function (): void {
    $generatorDiscovery = app(GeneratorDiscovery::class);

    expect($generatorDiscovery->isValidGenerator(TestGenerator::class))->toBeTrue();
});

it('rejects a non-existent class', function (): void {
    $generatorDiscovery = app(GeneratorDiscovery::class);

    expect($generatorDiscovery->isValidGenerator('App\\NonExistent\\Class'))->toBeFalse();
});

it('rejects a class that does not implement the interface', function (): void {
    $generatorDiscovery = app(GeneratorDiscovery::class);

    expect($generatorDiscovery->isValidGenerator(stdClass::class))->toBeFalse();
});

it('resolves a valid generator', function (): void {
    $generatorDiscovery = app(GeneratorDiscovery::class);
    $generator = $generatorDiscovery->resolve(TestGenerator::class);

    expect($generator)->toBeInstanceOf(TestGenerator::class);
    expect($generator->getName())->toBe('Test Report');
});

it('throws exception for invalid generator', function (): void {
    $generatorDiscovery = app(GeneratorDiscovery::class);

    $generatorDiscovery->resolve('App\\NonExistent\\Generator');
})->throws(GeneratorNotFoundException::class);

it('forgets the list of generators', function (): void {
    Cache::put(CacheKeys::GENERATORS, ['old']);

    app(GeneratorDiscovery::class)->clearCache();

    expect(Cache::has(CacheKeys::GENERATORS))->toBeFalse();
});

it('passes over files that are not generators', function (): void {
    $folder = sys_get_temp_dir() . '/generators-' . uniqid();
    File::ensureDirectoryExists($folder);
    File::put("{$folder}/helpers.php", "<?php\n\nfunction total(): int { return 1; }\n");
    File::put("{$folder}/Kind.php", "<?php\n\nnamespace App\\Reports;\n\nenum Kind { case Daily; }\n");
    config(['reporting.generator_paths' => [$folder, __DIR__ . '/../../src/Generator']]);

    $discovery = new GeneratorDiscovery;
    $discovery->clearCache();
    $options = $discovery->generatorOptions();
    File::deleteDirectory($folder);

    expect(array_keys($options))->toBe([TestGenerator::class]);
});
