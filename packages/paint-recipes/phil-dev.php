<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => [
        'public' => true,
        'translations' => 'blocking',
        // The painting technique, a nearly dry brush dragged over the raised details; a measure of paint; and the
        // French names that show how the case and the accents of a paint are compared.
        'words' => ['drybrush', 'brushfuls', 'Écarlate', 'ÉCARLATE', 'Ecarlate'],
    ],
    'fuzz' => [
        'targets' => [
            'recipes' => 'tests/Fuzz/recipes.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
    'infection' => [
        'mutators' => [
            // `PotNames::of()`: the path halved or not, the pot is the same; only a long chain is slower to follow.
            'Coalesce' => ['ignoreSourceCodeByRegex' => ['.*\\$this->next\\[\\$key\\] = \\$this->next\\[\\$next\\] \\?\\? \\$next;']],
            // `Guard::composed()`: four times the bound is above what any text shrinks, 3.5 times, so one of exactly that
            // length is refused either way.
            'LessThanOrEqualTo' => ['ignoreSourceCodeByRegex' => ['.*<= self::MOST_SHRINKING \\* \\$maxBytes.*']],
            // `PaintRecipes::adaptations()`: a store gives only recipes that have an origin.
            'NullSafePropertyCall' => ['ignoreSourceCodeByRegex' => ['.*\\$recipe->origin\\?->author === \\$original->author\\);']],
            // Sets read with `isset()` or by their keys: the value never counts.
            'TrueValue' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$enough\\[\\$names->of\\(\\$paint\\)\\] = true;',
                    '.*\\$this->low\\[\\$member\\]\\[\\$key\\] = true;',
                ],
            ],
        ],
    ],
];
