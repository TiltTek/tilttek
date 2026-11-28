<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit\Fixture;

use Override;
use Throwable;
use Tilttek\HomebrewHub\Contract\Transactions;

/**
 * Counts the transactions run, and those that ended in an exception.
 */
final class RecordingTransactions implements Transactions
{
    public int $runs = 0;

    public int $failures = 0;

    #[Override]
    public function run(callable $work): mixed
    {
        ++$this->runs;
        try {
            return $work();
        } catch (Throwable $throwable) {
            ++$this->failures;

            throw $throwable;
        }
    }
}
