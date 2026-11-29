<?php

declare(strict_types=1);

use Tilttek\CharacterSheet\Formula;
use Tilttek\CharacterSheet\Internal\FormulaParser;
use Tilttek\CharacterSheet\Internal\Step;
use Tilttek\CharacterSheet\SheetRules;

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'infection' => [
        'mutators' => [
            // These maps are read for their keys only, with isset() or array_keys(): the marker true or false tells the same.
            'TrueValue' => ['ignore' => [
                FormulaParser::class.'::primary',
                SheetRules::class.'::gear',
                SheetRules::class.'::checkPools',
            ]],
            // A dividend of 0 leaves no remainder and a divisor of 0 is refused first, so `<` and `<=` round the same.
            // Only the order of the binding levels counts here, not their values: 1, 2 and 3 or 0, 2 and 4 write the same text.
            'IncrementInteger' => ['ignore' => [
                Formula::class.'::canonical',
                // A step without a number carries 0, which no operation but a number and a call reads.
                Step::class.'::__construct',
            ]],
            'DecrementInteger' => ['ignore' => [
                Formula::class.'::canonical',
                Step::class.'::__construct',
            ]],
            'LessThan' => ['ignore' => [Formula::class.'::divide']],
        ],
    ],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    'fuzz' => [
        'targets' => [
            'formula' => 'tests/Fuzz/formula.php',
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
