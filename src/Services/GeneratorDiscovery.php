<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Services;

use Atendwa\Reporting\Consts\CacheKeys;
use Atendwa\Reporting\Consts\CacheTtl;
use Atendwa\Reporting\Contracts\GeneratorInterface;
use Atendwa\Reporting\Exceptions\GeneratorNotFoundException;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use ReflectionException;
use RuntimeException;

final class GeneratorDiscovery
{
    /**
     * Discover all generator classes implementing GeneratorInterface.
     *
     * @return array<int, class-string<GeneratorInterface>>
     */
    public function discover(): array
    {
        return Cache::remember(
            CacheKeys::GENERATORS,
            CacheTtl::ONE_HOUR,
            fn (): array => $this->scanGenerators()
        );
    }

    /**
     * Get generator options for Filament select dropdowns.
     *
     * @return array<string, string>
     */
    public function generatorOptions(): array
    {
        $options = [];

        collect($this->discover())->each(function (string $class) use (&$options): void {
            /** @var GeneratorInterface $instance */
            $instance = app($class);

            $options[$class] = $instance->getName();
        });

        return $options;
    }

    /**
     * Validate that a generator class exists and implements the interface.
     *
     * @throws ReflectionException
     */
    public function isValidGenerator(string $class): bool
    {
        if (! class_exists($class)) {
            return false;
        }

        $reflectionClass = new ReflectionClass($class);

        return $reflectionClass->implementsInterface(GeneratorInterface::class)
            && ! $reflectionClass->isAbstract();
    }

    /**
     * Resolve a generator instance from class name.
     *
     * @throws GeneratorNotFoundException
     * @throws ReflectionException
     */
    public function resolve(string $class): GeneratorInterface
    {
        if (! $this->isValidGenerator($class)) {
            throw GeneratorNotFoundException::forClass($class);
        }

        $generator = app($class);

        return $generator instanceof GeneratorInterface ? $generator : throw GeneratorNotFoundException::forClass($class);
    }

    /**
     * Clear the cached generator discovery results.
     */
    public function clearCache(): void
    {
        Cache::forget(CacheKeys::GENERATORS);
    }

    /**
     * Scan configured paths for generator implementations.
     *
     * @return array<int, class-string<GeneratorInterface>>
     *
     * @throws FileNotFoundException
     */
    private function scanGenerators(): array
    {
        $generators = [];

        /** @var array<int, string> $paths */
        $paths = config('reporting.generator_paths', []);

        collect($paths)
            ->filter(fn (string $path): bool => File::isDirectory($path))
            ->each(function (string $path) use (&$generators): void {
                $this->scanDirectory($path, $generators);
            });

        return $generators;
    }

    /**
     * Scan a directory for generator class files.
     *
     * @param  array<int, class-string<GeneratorInterface>>  $generators
     *
     * @throws FileNotFoundException
     * @throws RuntimeException
     */
    private function scanDirectory(string $path, array &$generators): void
    {
        collect(File::files($path))
            ->filter(fn ($file): bool => $file->getExtension() === 'php')
            ->each(function ($file) use (&$generators): void {
                $class = $this->resolveClassName($file->getPathname());

                if ($class !== null && $this->isValidGenerator($class)) {
                    $generators[] = $class;
                }
            });
    }

    /**
     * Resolve the fully qualified class name from a file path.
     *
     * @throws FileNotFoundException
     * @throws RuntimeException
     */
    private function resolveClassName(string $filePath): ?string
    {
        $contents = File::get($filePath);

        if (! preg_match('/namespace\s+(.+?);/', $contents, $nsMatch)) {
            return null;
        }

        if (! preg_match('/^(?:(?:abstract|final)\s+)*class\s+(\w+)/m', $contents, $classMatch)) {
            return null;
        }

        return $nsMatch[1] . '\\' . $classMatch[1];
    }
}
