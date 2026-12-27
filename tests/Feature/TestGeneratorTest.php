<?php

declare(strict_types=1);

use Atendwa\Reporting\Generator\TestGenerator;

it('filters data by category modifier', function (): void {
    $generator = new TestGenerator;
    $data = $generator->generate(['category' => 'Alpha']);

    expect($data)->toHaveCount(2);

    $data->each(function (array $row): void {
        expect($row['category'])->toBe('Alpha');
    });
});
