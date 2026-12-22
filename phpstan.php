<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::package()
    ->withExcludePaths([
        'tests/*/stubs/*',
    ])
    ->withParameters([
        'cognitive_complexity' => [
            'class' => 20,
            'function' => 10,
        ],
        'type_perfect' => [
            'narrow_param' => false,
            'no_mixed' => true,
        ],
    ])
    ->withIgnoredError(identifier: 'ternary.condNotBoolean', reportUnmatched: false)
    ->build();
