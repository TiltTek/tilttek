<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;

#[CoversClass(InMemoryLedger::class)]
#[UsesClass(LedgerEntry::class)]
final class InMemoryLedgerTest extends RecordLedgerTestCase
{
    public function testAResetForgetsEveryEntry(): void
    {
        $ledger = $this->ledger();
        $ledger->record($this->application('R-1', 'T-1', 'pl'));
        $ledger->reset();

        self::assertTrue($ledger->add($this->application('R-1', 'T-1', 'pl')));
    }

    #[Override]
    protected function ledger(): InMemoryLedger
    {
        return new InMemoryLedger();
    }
}
