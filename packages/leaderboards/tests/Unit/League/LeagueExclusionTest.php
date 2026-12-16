<?php

declare(strict_types=1);

namespace Tilttek\Leaderboards\Tests\Unit\League;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Leaderboards\Boards;
use Tilttek\Leaderboards\League\Leagues;
use Tilttek\Leaderboards\League\Membership;
use Tilttek\Leaderboards\League\Movement;
use Tilttek\Leaderboards\Tests\Unit\Fixture\Kit;

/**
 * The exclusions in the leagues, honoured only when the leagues are given them (Q116 of the round 118). The week
 * 2026-w45 of Toronto runs from Monday 2 November 05:00 UTC to Monday 9 November 05:00 UTC.
 */
#[CoversClass(Leagues::class)]
final class LeagueExclusionTest extends TestCase
{
    public function testAnExcludedMemberEntersNoDivisionAndIsNeitherMovedNorCounted(): void
    {
        $kit = $this->kit(true);
        $kit->leaderboards->exclude($this->member('member:2'), 'Lessons recorded twice', $this->at('2026-11-05 00:00'), 'xp');
        $kit->leaderboards->exclude($this->member('member:5'), 'Shared account', $this->at('2026-11-20 00:00'));
        $kit->leaderboards->exclude($this->member('member:6'), 'Another board', $this->at('2026-11-20 00:00'), 'plain');
        $kit->leaderboards->exclude($this->member('member:7'), 'Decided in error', $this->at('2026-11-20 00:00'), 'xp');
        $kit->leaderboards->lift($this->member('member:7'));
        $this->week($kit, [1 => 30, 2 => 20, 3 => 10, 4 => 40, 5 => 50, 6 => 5, 7 => 1]);

        self::assertSame(['bronze 1 member:1', 'bronze 1 member:3', 'bronze 1 member:4', 'bronze 2 member:6', 'bronze 2 member:7'], $this->lines($kit));
        self::assertNull($kit->leagues->membership('xp', $this->member('member:2')));
        self::assertSame(20, $kit->scores->score('xp', '2026-w45', $this->member('member:2'))?->value);

        // Excluded once in a division, member 4 leaves it: the two others go up, as a division of two does.
        $kit->clock->set('2026-11-04 00:00 UTC');
        $kit->leaderboards->exclude($this->member('member:4'), 'Lessons recorded twice', $this->at('2026-11-20 00:00'), 'xp');
        $kit->clock->set('2026-11-09 06:00 UTC');
        $kit->leagues->settleDue();

        self::assertSame(['settled xp 2026-w45 [member:1>promoted member:3>promoted member:6>promoted member:7>promoted member:4>stayed]'], $kit->recorder->told);
        self::assertSame(Movement::Stayed, $kit->leagues->membership('xp', $this->member('member:4'), '2026-w45')?->movement);
        self::assertSame(['silver', 'bronze', 'silver', 'bronze', 'bronze'], array_map(fn (int $member): string => $kit->leagues->tier('xp', $this->member('member:'.$member)), range(1, 5)));

        // Over before the next week, member 2's exclusion keeps them out of that one no more.
        $kit->clock->set('2026-11-10 13:00 UTC');
        $kit->record('next', 'member:2', 'lesson.done', '2026-11-10 12:00', 3);

        self::assertInstanceOf(Membership::class, $kit->leagues->membership('xp', $this->member('member:2'), '2026-w46'));
    }

    public function testADivisionOfExcludedMembersOnlyIsSettledWithoutMovingAnyone(): void
    {
        $kit = $this->kit(true);
        $this->week($kit, [1 => 30]);
        $kit->leaderboards->exclude($this->member('member:1'), 'Lessons recorded twice', $this->at('2026-11-20 00:00'), 'xp');
        $kit->clock->set('2026-11-09 06:00 UTC');
        $kit->leagues->settleDue();

        self::assertSame(['settled xp 2026-w45 [member:1>stayed]'], $kit->recorder->told);
        self::assertSame('bronze', $kit->leagues->tier('xp', $this->member('member:1')));
    }

    public function testWithoutTheExclusionsTheLeaguesIgnoreThem(): void
    {
        $kit = $this->kit(false);
        $kit->leaderboards->exclude($this->member('member:2'), 'Lessons recorded twice', $this->at('2026-11-20 00:00'), 'xp');
        $this->week($kit, [1 => 30, 2 => 20, 3 => 10]);

        self::assertSame(['bronze 1 member:1', 'bronze 1 member:2', 'bronze 1 member:3'], $this->lines($kit));

        $kit->clock->set('2026-11-09 06:00 UTC');
        $kit->leagues->settleDue();

        self::assertSame(['settled xp 2026-w45 [member:1>promoted member:2>promoted member:3>stayed]'], $kit->recorder->told);
    }

    private function kit(bool $exclusions): Kit
    {
        return new Kit(Boards::fromArray([
            'xp' => ['measure' => 'total', 'verbs' => ['lesson.done'], 'period' => 'week', 'league' => ['tiers' => ['bronze', 'silver', 'gold'], 'division_size' => 3, 'promoted' => 2, 'relegated' => 1]],
            'plain' => ['measure' => 'total', 'verbs' => ['lesson.done'], 'period' => 'week'],
        ], 'America/Toronto'), '2026-11-03 13:00 UTC', leagueExclusions: $exclusions);
    }

    /**
     * Records one lesson of each member on 3 November, a minute apart from noon UTC, in the order given.
     *
     * @param array<int, int> $quantities by member number
     */
    private function week(Kit $kit, array $quantities): void
    {
        $minute = 0;

        foreach ($quantities as $member => $quantity) {
            $kit->record('w-'.$member, 'member:'.$member, 'lesson.done', \sprintf('2026-11-03 12:%02d', ++$minute), $quantity);
        }
    }

    /**
     * @return list<string>
     */
    private function lines(Kit $kit): array
    {
        return array_map(static fn (Membership $membership): string => $membership->tier.' '.$membership->division.' '.$membership->member->toString(), $kit->leagueStore->memberships('xp', '2026-w45'));
    }

    private function member(string $reference): ResourceReference
    {
        return ResourceReference::fromString($reference);
    }

    private function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
