<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['larp', 'LARP', 'NPC', 'NPCs', 'apparieur']],
    'fuzz' => [
        'targets' => [
            'coin-system' => 'tests/Fuzz/coin-system.php',
            'pledge' => 'tests/Fuzz/pledge.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // The walk back from the oldest pledge takes from it only when the newer ones then need one pledge fewer;
            // taking nothing leaves the newer ones needing as many, never one fewer, so trying 0 finds nothing more.
            'GreaterThan' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$taken > 0; --\\$taken\\).*',
                ],
            ],
            // A row one quantity longer holds one more cell nobody reads.
            'IncrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$previous = array_fill\\(0, \\$quantity \\+ 1, self::NONE\\);.*',
                ],
            ],
            // The loop of the remainders: the remainder equal to the lot size walks the quantities of remainder 0 from
            // one lot further, with a window one lot shorter, which finds only counts already found; the remainder
            // equal to the quantity, when the lot is larger, has no quantity to walk.
            'LessThan' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$remainder < \\$unit && \\$remainder <= \\$quantity;.*',
                ],
            ],
            'LessThanOrEqualTo' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$remainder < \\$unit && \\$remainder <= \\$quantity;.*',
                ],
            ],
            // The window keeps one of two equal counts: dropping the older or keeping it gives the same best.
            'GreaterThanOrEqualTo' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$values\\[\\$tail - 1\\] >= \\$value\\).*',
                ],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
