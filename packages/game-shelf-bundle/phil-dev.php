<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['preordered']],
    'infection' => [
        'mutators' => [
            // The class of a definition made here is known: the cast only tells the analyser so.
            'CastString' => ['ignoreSourceCodeByRegex' => ['.*\\(string\\) \\$default->getClass\\(\\).*']],
            // The row was written just before, in the same transaction.
            'Throw_' => ['ignoreSourceCodeByRegex' => ['.*\\[\'seq\'\\] \\?\\? throw .*']],
            // The library puts the statuses, the kinds and the tags in order itself.
            'UnwrapArrayValues' => ['ignoreSourceCodeByRegex' => [
                '.*array_values\\(array_filter\\((CopyStatus|WishKind)::cases\\(\\).*',
                '.*return array_values\\(array_unique\\(array_filter\\(\\$tags.*',
            ]],
        ],
    ],
];
