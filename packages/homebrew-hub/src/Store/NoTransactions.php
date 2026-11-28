<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Store;

use Override;
use Tilttek\HomebrewHub\Contract\Transactions;

/**
 * Runs the work as it comes, without a transaction: for tests and stores in memory. An application whose stores share a
 * database passes its own `Transactions` instead.
 */
final readonly class NoTransactions implements Transactions
{
    #[Override]
    public function run(callable $work): mixed
    {
        return $work();
    }
}
