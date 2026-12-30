<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'deptrac' => [
        // The adapters under CheckinBundle\ implement the ports of phil/checkin-bundle: they are a layer of their own,
        // the only one that sees the application layer of the bundle; the rest of the library never sees it.
        // Progression\ alone sees tilttek/activity, suggested rather than required.
        'layers' => [
            'TilttekLarpCheckin' => ['^Tilttek\\\\LarpCheckin\\\\(?!CheckinBundle\\\\|Progression\\\\).*'],
            'TilttekLarpCheckinProgression' => ['^Tilttek\\\\LarpCheckin\\\\Progression\\\\.*'],
            'TilttekLarpCheckinCheckinBundle' => ['^Tilttek\\\\LarpCheckin\\\\CheckinBundle\\\\.*'],
        ],
        'ruleset' => [
            'TilttekLarpCheckin' => ['DefaultAllowed', 'PhilCheckin', 'TilttekLarpRulesQuiz'],
            'TilttekLarpCheckinProgression' => ['TilttekLarpCheckin', 'DefaultAllowed', 'TilttekActivity'],
            'TilttekLarpCheckinCheckinBundle' => ['TilttekLarpCheckin', 'DefaultAllowed', 'PhilCheckin', 'TilttekLarpRulesQuiz', 'PhilCheckinBundleApplication'],
        ],
    ],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['larp', 'LARP', 'npc', 'checkin', 'fuzzé', 'fuzzées']],
    'fuzz' => [
        'targets' => [
            'entry-rules' => 'tests/Fuzz/entry-rules.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
