<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Award;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Census;
use Tilttek\Badges\Contract\Holders;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Rarity;
use Tilttek\Badges\RarityScale;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryHolders;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;

#[CoversClass(Census::class)]
#[CoversClass(InMemoryHolders::class)]
#[CoversClass(InMemoryAwardStore::class)]
final class CensusTest extends TestCase
{
    private InMemoryAwardStore $awards;

    private InMemoryHolders $holders;

    private Catalog $catalog;

    #[Override]
    protected function setUp(): void
    {
        $this->awards = new InMemoryAwardStore();
        $this->holders = new InMemoryHolders($this->awards);
        $this->catalog = Catalog::fromArray([
            'common' => ['criterion' => ['manual' => true]],
            'rare' => ['criterion' => ['manual' => true]],
            'old' => ['archived' => true, 'criterion' => ['manual' => true]],
            'trial' => ['draft' => true, 'criterion' => ['manual' => true]],
        ]);
    }

    public function testTheHoldersAreCountedAmongTheActiveMembers(): void
    {
        $this->members(1, 3, '2026-11-01 10:00:00');
        $this->members(4, 5, '2026-11-06 10:00:00');
        $this->holders->seen($this->member(4), $this->at('2026-10-01 10:00:00'));
        $this->give('common', 1, 2);
        $this->give('common', 4, 5);
        $this->give('common', 9, 9);
        $this->awards->add(new Award('common', $this->member(1), 2, $this->at('2026-11-01 10:00:00')));
        $this->awards->withdraw(new Award('rare', $this->member(2), 1, $this->at('2026-11-01 10:00:00')));
        $this->give('rare', 3, 3);
        $this->awards->withdraw(new Award('rare', $this->member(3), 1, $this->at('2026-11-01 10:00:00')));

        self::assertSame(['member:1', 'member:2', 'member:4', 'member:5', 'member:9'], array_map(static fn (ResourceReference $member): string => $member->toString(), $this->awards->holders('common')));
        self::assertSame([], $this->awards->holders('rare'));
        self::assertSame(5, $this->holders->active($this->at('2026-11-01 10:00:00')));
        self::assertSame(2, $this->holders->active($this->at('2026-11-01 10:00:01')));
        self::assertSame(2, $this->holders->active($this->at('2026-11-06 10:00:00')));
        self::assertSame(0, $this->holders->active($this->at('2026-11-06 10:00:01')));
        self::assertSame(5, $this->holders->holding('common'));
        self::assertSame(4, $this->holders->holding('common', $this->at('2026-11-01 10:00:00')));
        self::assertSame(2, $this->holders->holding('common', $this->at('2026-11-06 10:00:00')));
        self::assertSame(0, $this->holders->holding('common', $this->at('2026-11-06 10:00:01')));
        self::assertSame(0, $this->holders->holding('rare'));
    }

    public function testARarityIsShownFromTheMinimums(): void
    {
        $census = new Census($this->catalog, $this->holders, new Clock('2026-11-30 12:00:00 UTC'));

        // Nineteen active members are too few, whatever the holders.
        $this->members(1, 19, '2026-11-01 12:00:00');
        $this->give('common', 1, 19);
        self::assertEquals(new Rarity('common', 19, 19), $census->rarity('common'));

        // Twenty are enough; four holders are too few.
        $this->members(20, 20, '2026-11-01 12:00:00');
        $this->give('rare', 1, 4);
        self::assertEquals(new Rarity('common', 19, 20, 95.0), $census->rarity('common'));
        self::assertEquals(new Rarity('rare', 4, 20), $census->rarity('rare'));

        $this->give('rare', 5, 5);
        self::assertEquals(new Rarity('rare', 5, 20, 25.0), $census->rarity('rare'));

        // A member last active before the period counts neither as active nor as holder.
        $this->holders->seen($this->member(21), $this->at('2026-10-31 11:59:59'));
        $this->give('rare', 21, 21);
        self::assertEquals(new Rarity('rare', 5, 20, 25.0), $census->rarity('rare'));
        $this->holders->seen($this->member(21), $this->at('2026-10-31 12:00:00'));
        self::assertEquals(new Rarity('rare', 6, 21, 28.6), $census->rarity('rare'));

        // The archived badges keep their rarity; the drafts have none.
        $this->give('old', 1, 7);
        self::assertEquals(new Rarity('old', 7, 21, 33.3), $census->rarity('old'));
        $this->give('trial', 1, 7);
        self::assertEquals(new Rarity('trial', 0, 0), $census->rarity('trial'));

        self::assertEquals([
            'common' => new Rarity('common', 19, 21, 90.5),
            'rare' => new Rarity('rare', 6, 21, 28.6),
            'old' => new Rarity('old', 7, 21, 33.3),
        ], $census->rarities());
    }

    public function testTheScaleIsTheSites(): void
    {
        $census = new Census($this->catalog, $this->holders, new Clock('2026-11-30 12:00:00 UTC'), new RarityScale(2, 1, 'P1D', ['rare' => 10, 'uncommon' => 50]));
        $this->members(1, 3, '2026-11-29 12:00:00');
        $this->give('rare', 1, 1);
        $this->give('common', 1, 2);
        $this->give('old', 1, 3);
        $this->members(4, 30, '2026-11-28 12:00:00');

        self::assertEquals(new Rarity('rare', 1, 3, 33.3, 'uncommon'), $census->rarity('rare'));
        self::assertEquals(new Rarity('common', 2, 3, 66.7), $census->rarity('common'));
        self::assertEquals(new Rarity('old', 3, 3, 100.0), $census->rarity('old'));

        $this->members(4, 30, '2026-11-29 12:00:00');
        self::assertEquals(new Rarity('rare', 1, 30, 3.3, 'rare'), $census->rarity('rare'));
    }

    public function testAShareIsNeverAboveAHundred(): void
    {
        $census = new Census($this->catalog, new class implements Holders {
            #[Override]
            public function active(DateTimeImmutable $since): int
            {
                return 20;
            }

            #[Override]
            public function holding(string $badge, ?DateTimeImmutable $activeSince = null): int
            {
                return 25;
            }
        }, new Clock());

        self::assertEquals(new Rarity('common', 25, 20, 100.0), $census->rarity('common'));
    }

    public function testAnUnknownBadgeHasNoRarity(): void
    {
        $this->expectExceptionObject(UnknownBadge::named('gold'));
        new Census($this->catalog, $this->holders, new Clock())->rarity('gold');
    }

    public function testABadgeNoOneHoldsLeavesTheCatalog(): void
    {
        $census = new Census($this->catalog, $this->holders, new Clock());
        $this->give('common', 1, 1);
        $this->give('old', 1, 1);

        $census->assertRemovable(Catalog::fromArray(['common' => ['criterion' => ['manual' => true]], 'old' => ['archived' => true, 'criterion' => ['manual' => true]]]));
        $census->assertRemovable($this->catalog);

        $this->expectExceptionObject(InvalidBadge::because('The badge "old" is held by 1 members: archive it rather than remove it.'));
        $census->assertRemovable(Catalog::fromArray(['common' => ['criterion' => ['manual' => true]]]));
    }

    public function testABadgeHeldByAMemberNoLongerActiveStays(): void
    {
        $census = new Census($this->catalog, $this->holders, new Clock());
        $this->awards->add(new Award('rare', $this->member(1), 1, $this->at('2020-01-01 10:00:00')));
        $this->awards->add(new Award('rare', $this->member(2), 1, $this->at('2020-01-01 10:00:00')));

        $this->expectExceptionObject(InvalidBadge::because('The badge "rare" is held by 2 members: archive it rather than remove it.'));
        $census->assertRemovable(new Catalog());
    }

    private function members(int $from, int $to, string $at): void
    {
        foreach (range($from, $to) as $id) {
            $this->holders->seen($this->member($id), $this->at($at));
        }
    }

    private function give(string $badge, int $from, int $to): void
    {
        foreach (range($from, $to) as $id) {
            $this->awards->add(new Award($badge, $this->member($id), 1, $this->at('2026-11-01 10:00:00')));
        }
    }

    private function member(int $id): ResourceReference
    {
        return ResourceReference::of('member', (string) $id);
    }

    private function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
