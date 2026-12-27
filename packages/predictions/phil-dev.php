<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    'infection' => [
        'mutators' => [
            // The outcome of a question on a number is checked to be a decimal integer when the question is made: PHP
            // subtracts it the same with or without the cast PHPStan asks for.
            'CastInt' => [
                'ignoreSourceCodeByRegex' => ['.*\\$pick->number - \\(int\\) \\$this->outcome.*'],
            ],
        ],
    ],
];
