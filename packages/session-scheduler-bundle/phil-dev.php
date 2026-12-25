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
            // The drivers give texts and integers back as such: `Rows` only tells the analyser so.
            'UnwrapArrayMap' => ['ignoreSourceCodeByRegex' => ['.*array_map\\(Rows::(text|integer)\\(\\.\\.\\.\\), .*']],
            'CastInt' => ['ignoreSourceCodeByRegex' => [
                // The file of one event holds its two markers: the casts are for the analyser.
                '.*\\(int\\) strr?pos\\(\\$file, .*',
                // A subtraction turns the day of the month into the same integer.
                '.*\\(int\\) \\$start->format\\(\'j\'\\) - 1.*',
            ]],
            // PDO writes an object that has a text as that text.
            'CastString' => ['ignoreSourceCodeByRegex' => ['.*\'recurrence\' => \\(string\\) \\$series->rule,']],
            // A query of the library holds both ends of its cursor, or none.
            'LogicalAnd' => ['ignoreSourceCodeByRegex' => ['.*\\$query->afterStart instanceof DateTimeImmutable && null !== \\$query->afterSession.*']],
            // The row was written just before, in the same transaction.
            'Throw_' => ['ignoreSourceCodeByRegex' => ['.*return \\$this->sequence\\(\\$table, \\$id\\) \\?\\? throw .*']],
            // The store numbers the players itself: only the analyser needs a list.
            'UnwrapArrayValues' => ['ignoreSourceCodeByRegex' => ['.*\\$players = array_values\\(array_filter\\(\\$series->players, .*']],
        ],
    ],
];
