<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Contracts;

use Illuminate\Support\Collection;

interface GeneratorInterface
{
    /**
     * @param  array<string, mixed>  $modifiers
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function generate(array $modifiers): Collection;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getModifiers(): array;

    /**
     * @return array<int, string>
     */
    public function getHeaders(): array;

    public function getName(): string;

    public function getGroup(): string;

    public function getDescription(): string;

    /**
     * @param  array<string, mixed>  $modifiers
     */
    public function validateModifiers(array $modifiers): bool;

    public function estimateExecutionTime(): int;

    public function isHeavy(): bool;

    /**
     * @return array<string, mixed>
     */
    public function getDefaultParameters(): array;

    /**
     * @return array{group_rows_by: string, group_columns_by: string, group_value_column: string}|null
     */
    public function getGroupingConfig(): ?array;
}
