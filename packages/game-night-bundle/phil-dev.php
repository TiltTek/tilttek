<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    'infection' => [
        'mutators' => [
            // A clock ignores a negative pause.
            'DecrementInteger' => ['ignoreSourceCodeByRegex' => ['.*->sleep\\(random_int\\(0, .*']],
            // The class of a definition made here is known: the cast only tells the analyser so.
            'CastString' => ['ignoreSourceCodeByRegex' => ['.*\\(string\\) \\$default->getClass\\(\\).*']],
            // The drivers give integers back as such: `Rows` only tells the analyser so.
            'UnwrapArrayMap' => ['ignoreSourceCodeByRegex' => ['.*array_map\\(Rows::integer\\(\\.\\.\\.\\), .*']],
            // The row was written just before, in the same transaction.
            'Throw_' => ['ignoreSourceCodeByRegex' => ['.*\\$this->sequence\\(\\$night->id\\) \\?\\? throw .*']],
        ],
    ],
];
