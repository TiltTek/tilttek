<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'infection' => [
        'mutators' => [
            // `RuleFiles::document()` reads one byte past the limit so that the reader sees a file too large; two bytes past
            // it are refused all the same.
            'IncrementInteger' => ['ignoreSourceCodeByRegex' => ['.*file_get_contents\\(\\$file, length: RulesReader::MAX_BYTES \\+ 1\\).*']],
        ],
    ],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['lanterns', 'rejouable']],
];
