<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalReminderLedger;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(DbalReminderLedger::class)]
final class DbalReminderLedgerTest extends TestCase
{
    public function testOnlyTheReminderNamedIsGivenBackOrForgotten(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$first, $second] = $site->plan();
        $at = $first->startsAt;
        $later = $at->modify('+1 day');
        $ledger = $site->ledger;

        foreach ([[$first, $at], [$first, $later], [$second, $at]] as [$session, $start]) {
            foreach (['ada', 'bob'] as $member) {
                self::assertTrue($ledger->claim($session->id, $member, $start));
                self::assertFalse($ledger->claim($session->id, $member, $start));
            }
        }

        $ledger->release($first->id, 'ada', $at);

        self::assertSame([['bob'], ['ada', 'bob'], ['ada', 'bob']], [$ledger->reminded($first->id, $at), $ledger->reminded($first->id, $later), $ledger->reminded($second->id, $at)]);

        $ledger->forget('ada');

        self::assertSame([['bob'], ['bob'], ['bob']], [$ledger->reminded($first->id, $at), $ledger->reminded($first->id, $later), $ledger->reminded($second->id, $at)]);
    }
}
