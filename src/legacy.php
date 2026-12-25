<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (! str_starts_with($class, 'Reporting\\')) {
        return;
    }

    $renamed = 'Atendwa\\' . $class;

    if (class_exists($renamed) || interface_exists($renamed) || trait_exists($renamed)) {
        class_alias($renamed, $class);
    }
});
