<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'infection' => [
        'mutators' => [
            // L'identifiant d'une demande (Claims::id()) est tiré au hasard : tirer à partir de -1 ou de 1 plutôt que de 0
            // donne un identifiant tout aussi valable, de 16 chiffres hexadécimaux.
            'IncrementInteger' => ['ignoreSourceCodeByRegex' => ['.*random_int\\(0, .PHP_INT_MAX\\).*']],
            'DecrementInteger' => ['ignoreSourceCodeByRegex' => ['.*random_int\\(0, .PHP_INT_MAX\\).*']],
        ],
    ],
    'phpstan' => [
        'ignoreErrors' => [
            // à corriger : interfaces publiques hors d'un espace de noms Contract, à déplacer.
            ['identifier' => 'symplify.requiredInterfaceContractNamespace', 'paths' => [
                'src/AwardObserver.php',
                'src/Criterion/Criterion.php',
                'src/Criterion/Leaf.php',
                'src/Criterion/Reading.php',
                'src/Measures.php',
                'src/ShareChannel.php',
                'src/Store/AwardStore.php',
                'src/Store/GrantStore.php',
                'src/Store/ProfileStore.php',
                'src/Store/ProgressStore.php',
            ]],
        ],
    ],
    'docs' => ['public' => true, 'words' => ['Fediverse', 'Fédivers']],
];
