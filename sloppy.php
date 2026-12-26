<?php

declare(strict_types=1);

return [
    'paths' => ['src', 'config', 'tests'],

    'exclude' => ['vendor', 'node_modules', 'migrations'],

    'baseline' => '.sloppy-baseline.json',

    'fail_on' => 'high',
];
