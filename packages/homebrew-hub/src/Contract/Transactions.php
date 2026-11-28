<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Contract;

/**
 * Runs the writes of one adoption — the table's rules, then the subscription — as one: all are kept, or none. An
 * application runs the work inside the transaction of the database that holds both stores.
 */
interface Transactions
{
    /**
     * Runs the work and returns what it returns; when the work throws, nothing it wrote is kept, and the exception goes
     * on.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function run(callable $work): mixed;
}
