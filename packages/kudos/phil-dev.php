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
            // The lock is released by the `finally` that follows its acquisition, and a lock released has nothing left
            // for its destruction to release: whether the lock also releases itself on destruction changes nothing
            // observable. It is turned off so that the explicit release is the one that is tested.
            'FalseValue' => [
                'ignoreSourceCodeByRegex' => ['.*createLock\\(self::resource\\(\\$giver\\), self::TTL, autoRelease: false\\).*'],
            ],
            // The read that counts a giver's thanks takes twice the cap: a cancellation follows the thanks it cancels,
            // so those entries hold the cap's count of thanks or every entry. A wider read counts the same, only
            // slower.
            'IncrementInteger' => [
                'ignoreSourceCodeByRegex' => ['.*\\$this->journal->read\\(0, 2 \\* \\$max, \\$filter\\).*'],
            ],
        ],
    ],
];
