<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['larp', 'LARP']],
    'fuzz' => [
        'targets' => [
            'rules-quiz' => 'tests/Fuzz/rules-quiz.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // An answer is kept under its question, and PHP turns a key of digits into an integer: the cast changes no key.
            'CastString' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$read\\[\\(string\\) \\$question\\] = \\$right;.*',
                ],
            ],
            // The questions and the topics drawn are only looked up with isset() and keys: a false value holds there
            // as a true one.
            'TrueValue' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$picked\\[\\$id\\] = true;.*',
                    '.*\\$topics\\[\\$quiz->questions\\[\\$id\\]->topic\\] = true;.*',
                    '.*\\$topics\\[\\$topic\\] = true;.*',
                ],
            ],
            // array_diff() compares the keys as text already: an integer key and its text are the same key there.
            'UnwrapArrayMap' => [
                'ignoreSourceCodeByRegex' => [
                    '.*array_diff\\(array_map\\(strval\\(\\.\\.\\.\\), array_keys\\(\\$fields\\)\\), \\$known\\);.*',
                ],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
