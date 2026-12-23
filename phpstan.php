<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::package()
    ->withExcludePaths([
        'tests/*/stubs/*',
    ])
    ->withCognitiveComplexity(class: 20, function: 10)
    ->withParameters([
        'type_perfect' => [
            'no_mixed' => true,
        ],
    ])
    ->withIgnoredError(identifier: 'ternary.condNotBoolean', reportUnmatched: false)
    ->build();
