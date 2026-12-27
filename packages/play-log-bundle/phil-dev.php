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
            // The drivers give integers back as such: `Rows` only tells the analyser so.
            'UnwrapArrayMap' => ['ignoreSourceCodeByRegex' => ['.*array_map\\(Rows::integer\\(\\.\\.\\.\\), .*']],
            // The row was written just before, in the same transaction.
            'Throw_' => ['ignoreSourceCodeByRegex' => ['.*\\$this->sequence\\(\\$play->id\\) \\?\\? throw .*']],
        ],
    ],
];
