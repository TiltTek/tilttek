<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;
use Tilttek\LegacyCampaign\Tests\Unit\Fixture\Exports;
use Tilttek\LegacyCampaign\Tests\Unit\Fixture\InterruptedStore;

/**
 * A campaign read while another game master adds an element, seals an envelope and makes a change.
 */
#[CoversClass(LegacyCampaign::class)]
final class InterruptedReadingTest extends TestCase
{
    /**
     * @return iterable<string, array{'journal'|'envelopes'|'elements'}>
     */
    public static function readings(): iterable
    {
        yield 'after the journal' => ['journal'];
        yield 'after the envelopes' => ['envelopes'];
        yield 'after the elements' => ['elements'];
    }

    /**
     * @param 'journal'|'envelopes'|'elements' $reading
     */
    #[DataProvider('readings')]
    public function testAnExportHoldsTogetherWhateverPassesMeanwhile(string $reading): void
    {
        [$store, $campaign] = $this->interrupted($reading);

        $export = Exports::decoded($campaign, 'c');
        $read = CampaignExport::read($export);

        self::assertCount(1, $read->journal);
        self::assertCount(5, $store->journal('c'), 'The other writer did pass.');
        self::assertCount(5, CampaignExport::read(Exports::decoded($campaign, 'c'))->journal);
    }

    /**
     * @param 'journal'|'envelopes'|'elements' $reading
     */
    #[DataProvider('readings')]
    public function testTheViewsOfThePlayersHoldTogetherToo(string $reading): void
    {
        [, $campaign] = $this->interrupted($reading);
        self::assertSame(1, $campaign->sheet('c', Perspective::Players)->changes);

        [, $campaign] = $this->interrupted($reading);
        self::assertCount(1, $campaign->journal('c', Perspective::Players));
    }

    /**
     * @param 'journal'|'envelopes'|'elements' $reading
     */
    #[DataProvider('readings')]
    public function testAChangeDecidedOnAnOldReadingIsRefused(string $reading): void
    {
        [$store, $campaign] = $this->interrupted($reading);

        try {
            $campaign->unlock('tomb', $this->at());
            self::fail('A change is written over a journal that has moved on.');
        } catch (LegacyConflict $legacyConflict) {
            self::assertSame('The journal of "c" has moved on: reload the campaign and try again.', $legacyConflict->getMessage());
        }

        self::assertCount(5, $store->journal('c'));
    }

    /**
     * @param 'journal'|'envelopes'|'elements' $reading
     *
     * @return array{InMemoryLegacyCampaignStore, LegacyCampaign}
     */
    private function interrupted(string $reading): array
    {
        $store = new InMemoryLegacyCampaignStore();
        $other = new LegacyCampaign($store);
        $other->addElement(new Element('city', 'c', 'city', 'Port Alder', true));
        $other->addElement(new Element('tomb', 'c', 'place', 'The tomb'));
        $other->startNextWeek('c', $this->at());

        $interrupted = new InterruptedStore($store);
        $interrupted->after($reading, function () use ($other): void {
            $other->addElement(new Element('ship', 'c', 'item', 'The ship'));
            $other->addEnvelope(new Envelope('sail', 'c', 'Open when the ship is found', Condition::unlocked('ship'), unlocks: ['tomb']));
            $other->unlock('ship', $this->at());
            $other->destroy('ship', $this->at());
        });

        return [$store, new LegacyCampaign($interrupted)];
    }

    private function at(): Occasion
    {
        return new Occasion(new DateTimeImmutable('2026-12-10 UTC'), 'member-gm');
    }
}
