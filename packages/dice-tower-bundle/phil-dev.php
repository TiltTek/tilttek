<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'docs' => ['public' => true],
    'infection' => [
        'mutators' => [
            // pdo_sqlite, pdo_mysql and pdo_pgsql give an integer column as an int since PHP 8.1: the cast only guards a
            // driver that would give a string.
            // The place of a total is read from digits, which a subtraction makes an int with or without the cast.
            'CastInt' => ['ignoreSourceCodeByRegex' => ['.*return is_numeric\\(\$value\\) \\? \\(int\\) \$value : 0;.*', '.*\$places\\[\$name\\] = \\(int\\) \$match\\[1\\] - 1;.*']],
        ],
    ],
    'paths' => ['src', 'tests'],
];
