<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    // The cipher and the pieces the documentation names; « normaliseur » names `AnswerNormalizer` in French.
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['Vigenère', 'pentominoes', 'pentaminos', 'normaliseur']],
    'infection' => [
        'mutators' => [
            // The answer, and the text of a cipher, are checked as UTF-8 before they are normalized, and preg_replace()
            // answers null only on a subject that is not: the cast never meets a null, and the mutant without it cannot
            // be told apart.
            'CastString' => [
                'ignoreSourceCodeByRegex' => ['\\$(text|bare) = \\(string\\) preg_replace\\(.*'],
            ],
        ],
    ],
    'fuzz' => [
        'targets' => [
            'scenario' => 'tests/Fuzz/scenario.php',
            'ciphers' => 'tests/Fuzz/ciphers.php',
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
