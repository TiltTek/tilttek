<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'docs' => ['public' => true],
    'paths' => ['src', 'tests'],
    // The mutants no test can tell from the original, each with its reason.
    'infection' => [
        'mutators' => [
            // `isset()` is true for a key holding false as well: the aliases already followed are read by their key alone.
            'TrueValue' => ['ignoreSourceCodeByRegex' => ['.*\\$seen\\[\\$id\\] = true;']],
            // The connections left by `array_unique()` keep their keys, but the first one is always at 0 and only the
            // count and that first one are read: the same with or without a renumbering.
            'UnwrapArrayValues' => ['ignoreSourceCodeByRegex' => ['.*return array_values\\(array_unique\\(\\$connections\\)\\);']],
            // `Bundle::build()` of Symfony does nothing: the call is only there for a parent that one day would.
            'MethodCallRemoval' => ['ignoreSourceCodeByRegex' => ['.*parent::build\\(\\$container\\);']],
        ],
    ],
];
