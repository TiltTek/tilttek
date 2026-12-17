<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'infection' => [
        'mutators' => [
            // The unit past the last one, in `StreakCalculator::status()`, once no active unit is left to jump to: it only
            // has to lie after `$end` for the loop to stop, and nothing reads it after; `$end + 2` stops it the same.
            'IncrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '\\$unit = \\$next < \\$count \\? \\$active\\[\\$next\\] : \\$end \\+ 1;',
                ],
            ],
            // `StreakKeeper::refreshSharedOf()` passes over the shared streaks of other streaks and those not accepted yet
            // only to spare their reads: refreshed, they would be noted on the run they already show, and said nothing.
            'LogicalAnd' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$shared->streak === \\$rule->name && \\$shared->isAccepted\\(\\).*',
                ],
            ],
            // `SymfonySharedStreakLock` releases its locks itself, in `finally`: a lock released on its destruction as well
            // finds itself released already.
            'FalseValue' => [
                'ignoreSourceCodeByRegex' => [
                    '.*createLock\\(\\$resource, self::TTL, autoRelease: false\\).*',
                ],
            ],
            // The hours and minutes `StreakUnit` reads are digits, from `format('G')`, `format('i')` or a pattern that
            // admits only digits: PHP multiplies and adds them as integers with or without the cast.
            'CastInt' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\(int\\) \\$local->format\\(\'G\'\\) \\* 60 \\+ \\(int\\) \\$local->format\\(\'i\'\\).*',
                    'return \\(int\\) \\$parts\\[\'hour\'\\] \\* 60 \\+ \\(int\\) \\$parts\\[\'minute\'\\];',
                ],
            ],
        ],
    ],
    'phpstan' => [
        'ignoreErrors' => [
            // à corriger : interfaces publiques hors d'un espace de noms Contract, à déplacer.
            ['identifier' => 'symplify.requiredInterfaceContractNamespace', 'paths' => [
                'src/ProgressionObserver.php',
                'src/Season/SeasonSchedule.php',
                'src/Store/ExperienceStore.php',
                'src/Store/MilestoneStore.php',
                'src/Store/StreakStore.php',
                'src/Streak/TimezoneResolver.php',
            ]],
        ],
    ],
    'docs' => ['public' => true],
];
