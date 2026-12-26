<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['waitlist']],
    'infection' => [
        'mutators' => [
            // Only the analyser needs these casts: the driver sends each identifier as a text.
            'CastString' => ['ignoreSourceCodeByRegex' => ['.*\\(string\\) \\$(division|judge|criterion)\\b.*']],
            // The public vote is closed without a badge reader.
            'NullSafeMethodCall' => ['ignoreSourceCodeByRegex' => ['.*badges\\?->read\\(.*']],
            // A null character cuts a text on PostgreSQL only: the integration suite tests it.
            'ReturnRemoval' => ['ignoreSourceCodeByRegex' => ['.*return \\[\\];.*']],
            'Throw_' => ['ignoreSourceCodeByRegex' => [
                '.*throw ContestNotFound::withId\\(\\$contest\\) : \\$contest.*',
                // Neither column is nullable, and nobody judges without a window: only the analyser asks.
                '.*moment\\(\'(opens|closes)_at\'\\) \\?\\? throw .*',
                '.*timetable->judging(Opens|Closes) \\?\\? throw .*',
            ]],
            // The keys of these lists are lost once they are kept: only the analyser asks for a list.
            'UnwrapArrayValues' => ['ignoreSourceCodeByRegex' => [
                '.*array_values\\(array_filter\\(.*\\$other !== \\$(judge|person).*',
                '.*RunningOrder::of\\(\\$registrations, array_values\\(\\$ids\\).*',
                '.*array_map\\(Rows::text\\(\\.\\.\\.\\), array_values\\(.*',
            ]],
            // The identifiers read are texts already, and the names of the JSON are those of the table, whatever the library's.
            'UnwrapArrayMap' => ['ignoreSourceCodeByRegex' => ['.*array_map\\(Rows::text\\(\\.\\.\\.\\), \\$this->connection.*', '.*Rows::json\\(array_map\\(.*']],
        ],
    ],
];
