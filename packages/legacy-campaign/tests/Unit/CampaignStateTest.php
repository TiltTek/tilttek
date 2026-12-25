<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignState;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\ElementStatus;
use Tilttek\LegacyCampaign\Exception\ElementNotFound;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Sticker;

#[CoversClass(CampaignState::class)]
#[CoversClass(ElementNotFound::class)]
final class CampaignStateTest extends TestCase
{
    public function testElementsStartInTheirBoxOrInPlay(): void
    {
        $state = CampaignState::replay($this->elements(), []);

        self::assertSame(ElementStatus::Unlocked, $state->status('city'));
        self::assertTrue($state->isRevealed('city'));
        self::assertSame(ElementStatus::Locked, $state->status('vault'));
        self::assertFalse($state->isRevealed('vault'));
        self::assertSame([], $state->stickers('city'));
        self::assertFalse($state->hasSticker('city', 'scarred'));
        self::assertFalse($state->isOpened('env'));
        self::assertSame(0, $state->sequence());
        self::assertNull($state->changedAt());
    }

    public function testTheJournalIsReplayedInOrder(): void
    {
        $early = $this->occasion('2026-12-01 20:00');
        $late = $this->occasion('2026-12-08 20:00');
        $scar = new Sticker('scarred', 'Siege');
        $wall = new Sticker('fortified');
        $state = CampaignState::replay($this->elements(), [
            new PermanentChange('c', 1, ChangeKind::Marked, 'city', $early, $scar),
            new PermanentChange('c', 2, ChangeKind::Marked, 'city', $early, $wall),
            new PermanentChange('c', 3, ChangeKind::EnvelopeOpened, 'env', $early),
            new PermanentChange('c', 4, ChangeKind::Unlocked, 'vault', $early, cause: 3),
            new PermanentChange('c', 5, ChangeKind::Destroyed, 'city', $late),
            new PermanentChange('c', 6, ChangeKind::Destroyed, 'tomb', $late),
        ]);

        self::assertSame(ElementStatus::Destroyed, $state->status('city'));
        self::assertTrue($state->isRevealed('city'));
        self::assertSame([$scar, $wall], $state->stickers('city'));
        self::assertTrue($state->hasSticker('city', 'fortified'));
        self::assertFalse($state->hasSticker('city', 'cursed'));
        self::assertTrue($state->isOpened('env'));
        self::assertFalse($state->isOpened('other'));
        self::assertSame(ElementStatus::Unlocked, $state->status('vault'));
        self::assertTrue($state->isRevealed('vault'));
        self::assertSame(ElementStatus::Destroyed, $state->status('tomb'));
        self::assertFalse($state->isRevealed('tomb'), 'An element destroyed in its box was never seen.');
        self::assertSame(6, $state->sequence());
        self::assertSame($late->at, $state->changedAt());
    }

    public function testWithLeavesTheStateItCameFromAsItWas(): void
    {
        $state = CampaignState::replay($this->elements(), []);
        $next = $state->with(new PermanentChange('c', 1, ChangeKind::Unlocked, 'vault', $this->occasion('2026-12-01 20:00')));

        self::assertSame(ElementStatus::Locked, $state->status('vault'));
        self::assertSame(0, $state->sequence());
        self::assertSame(ElementStatus::Unlocked, $next->status('vault'));
        self::assertSame(1, $next->sequence());
    }

    public function testAnUnknownElementIsNotFound(): void
    {
        $state = CampaignState::replay($this->elements(), []);

        foreach ([
            static fn (): mixed => $state->status('ghost'),
            static fn (): mixed => $state->isRevealed('ghost'),
            static fn (): mixed => $state->stickers('ghost'),
            static fn (): mixed => $state->hasSticker('ghost', 's'),
            fn (): mixed => $state->with(new PermanentChange('c', 1, ChangeKind::Unlocked, 'ghost', $this->occasion('2026-12-01'))),
            fn (): mixed => $state->with(new PermanentChange('c', 1, ChangeKind::Destroyed, 'ghost', $this->occasion('2026-12-01'))),
            fn (): mixed => $state->with(new PermanentChange('c', 1, ChangeKind::Marked, 'ghost', $this->occasion('2026-12-01'), new Sticker('s'))),
        ] as $read) {
            try {
                $read();
                self::fail('An unknown element is read.');
            } catch (ElementNotFound $missing) {
                self::assertSame('No element "ghost".', $missing->getMessage());
            }
        }
    }

    /**
     * @return list<Element>
     */
    private function elements(): array
    {
        return [
            new Element('city', 'c', 'city', 'City', true),
            new Element('vault', 'c', 'place', 'Vault'),
            new Element('tomb', 'c', 'place', 'Tomb'),
        ];
    }

    private function occasion(string $at): Occasion
    {
        return new Occasion(new DateTimeImmutable($at.' UTC'), 'member-gm');
    }
}
