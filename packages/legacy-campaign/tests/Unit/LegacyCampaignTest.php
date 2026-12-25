<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use Closure;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\ElementStatus;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\ElementNotFound;
use Tilttek\LegacyCampaign\Exception\EnvelopeNotFound;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Sticker;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

#[CoversClass(LegacyCampaign::class)]
#[CoversClass(InMemoryLegacyCampaignStore::class)]
#[CoversClass(LegacyConflict::class)]
#[CoversClass(EnvelopeNotFound::class)]
final class LegacyCampaignTest extends TestCase
{
    private InMemoryLegacyCampaignStore $store;

    private LegacyCampaign $campaign;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryLegacyCampaignStore();
        $this->campaign = new LegacyCampaign($this->store);
        $this->campaign->addElement(new Element('city', 'c', 'city', 'Port Alder', true));
        $this->campaign->addElement(new Element('king', 'c', 'npc', 'The king', true));
        $this->campaign->addElement(new Element('tomb', 'c', 'place', 'The tomb'));
        $this->campaign->addElement(new Element('cult', 'c', 'faction', 'The cult'));
        $this->campaign->addElement(new Element('crown', 'c', 'item', 'The crown'));
    }

    public function testElementsAreAddedOnceAndFound(): void
    {
        $element = new Element('ship', 'c', 'item', 'Ship');

        self::assertSame($element, $this->campaign->addElement($element));
        self::assertSame($element, $this->campaign->element('ship'));
        self::assertSame(['city', 'king', 'tomb', 'cult', 'crown', 'ship'], array_map(static fn (Element $e): string => $e->id, $this->store->elements('c')));
        self::assertSame([], $this->store->elements('other'));

        $this->conflict(fn (): mixed => $this->campaign->addElement(new Element('ship', 'd', 'item', 'Other ship')), 'An element "ship" already exists.');
        self::assertSame($element, $this->campaign->element('ship'));

        $this->expectException(ElementNotFound::class);
        $this->expectExceptionMessageIsOrContains('No element "ghost".');
        $this->campaign->element('ghost');
    }

    public function testACampaignHoldsAThousandElements(): void
    {
        for ($i = 1; $i <= 1_000; ++$i) {
            $this->campaign->addElement(new Element('e'.$i, 'big', 'item', 'Item'));
        }

        $this->invalid(fn (): mixed => $this->campaign->addElement(new Element('e1001', 'big', 'item', 'Item')), 'A campaign holds 1000 elements at most.');
        $this->conflict(fn (): mixed => $this->campaign->addElement(new Element('e1', 'big', 'item', 'Item')), 'An element "e1" already exists.');
        self::assertNull($this->store->element('e1001'));
        $this->campaign->addElement(new Element('e1001', 'other', 'item', 'Item'));
        self::assertSame('other', $this->campaign->element('e1001')->campaign);
    }

    public function testEnvelopesAreSealedOnceAndFound(): void
    {
        $envelope = new Envelope('fall', 'c', 'Open when the city falls', Condition::destroyed('city'), 'Ash.', ['tomb']);

        self::assertSame($envelope, $this->campaign->addEnvelope($envelope));
        self::assertSame($envelope, $this->campaign->envelope('fall'));
        self::assertSame([$envelope], $this->store->envelopes('c'));
        self::assertSame([], $this->store->envelopes('other'));

        $this->conflict(fn (): mixed => $this->campaign->addEnvelope(new Envelope('fall', 'c', 'Again', Condition::manual())), 'An envelope "fall" already exists.');
        self::assertSame($envelope, $this->campaign->envelope('fall'));

        $this->expectException(EnvelopeNotFound::class);
        $this->expectExceptionMessageIsOrContains('No envelope "ghost".');
        $this->campaign->envelope('ghost');
    }

    public function testAnEnvelopeNamesElementsOfItsCampaignOnly(): void
    {
        $this->campaign->addElement(new Element('elsewhere', 'd', 'city', 'Elsewhere'));

        $this->conflict(fn (): mixed => $this->campaign->addEnvelope(new Envelope('a', 'c', 'L', Condition::destroyed('elsewhere'))), 'The envelope "a" names the element "elsewhere" of another campaign.');
        $this->conflict(fn (): mixed => $this->campaign->addEnvelope(new Envelope('b', 'c', 'L', Condition::manual(), unlocks: ['tomb', 'elsewhere'])), 'The envelope "b" names the element "elsewhere" of another campaign.');

        try {
            $this->campaign->addEnvelope(new Envelope('c', 'c', 'L', Condition::manual(), unlocks: ['ghost']));
            self::fail('An envelope names a missing element.');
        } catch (ElementNotFound $elementNotFound) {
            self::assertSame('No element "ghost".', $elementNotFound->getMessage());
        }

        self::assertSame([], $this->store->envelopes('c'));
    }

    public function testACampaignHoldsTwoHundredEnvelopes(): void
    {
        for ($i = 1; $i <= 200; ++$i) {
            $this->campaign->addEnvelope(new Envelope('env'.$i, 'c', 'L', Condition::manual()));
        }

        $this->invalid(fn (): mixed => $this->campaign->addEnvelope(new Envelope('env201', 'c', 'L', Condition::manual())), 'A campaign holds 200 envelopes at most.');
        $this->conflict(fn (): mixed => $this->campaign->addEnvelope(new Envelope('env1', 'c', 'L', Condition::manual())), 'An envelope "env1" already exists.');
        self::assertNull($this->store->envelope('env201'));
    }

    public function testUnlockingBringsAnElementIntoPlay(): void
    {
        $occasion = $this->at('2026-12-01 20:00', 'The map.');
        $changes = $this->campaign->unlock('tomb', $occasion);

        self::assertCount(1, $changes);
        self::assertSame('c', $changes[0]->campaign);
        self::assertSame(1, $changes[0]->sequence);
        self::assertSame(ChangeKind::Unlocked, $changes[0]->kind);
        self::assertSame('tomb', $changes[0]->subject);
        self::assertSame($occasion, $changes[0]->occasion);
        self::assertNull($changes[0]->cause);
        self::assertSame($changes, $this->campaign->journal('c', Perspective::GameMaster));
        self::assertSame(ElementStatus::Unlocked, $this->campaign->state('c')->status('tomb'));

        $this->conflict(fn (): mixed => $this->campaign->unlock('tomb', $this->at('2026-12-02')), 'The element "tomb" is already unlocked.');
        $this->campaign->destroy('tomb', $this->at('2026-12-02'));
        $this->conflict(fn (): mixed => $this->campaign->unlock('tomb', $this->at('2026-12-03')), 'The element "tomb" is already destroyed.');
        $this->expectException(ElementNotFound::class);
        $this->campaign->unlock('ghost', $this->at('2026-12-03'));
    }

    public function testDestroyingIsForGood(): void
    {
        $changes = $this->campaign->destroy('cult', $this->at('2026-12-01'));

        self::assertSame(ChangeKind::Destroyed, $changes[0]->kind);
        self::assertSame(ElementStatus::Destroyed, $this->campaign->state('c')->status('cult'));
        $this->conflict(fn (): mixed => $this->campaign->destroy('cult', $this->at('2026-12-02')), 'The element "cult" is already destroyed.');
        $this->campaign->destroy('city', $this->at('2026-12-02'));
        self::assertSame(2, $this->campaign->state('c')->sequence());

        $this->expectException(ElementNotFound::class);
        $this->campaign->destroy('ghost', $this->at('2026-12-03'));
    }

    public function testOnlyAnElementInPlayTakesAStickerAndKeepsIt(): void
    {
        $scar = new Sticker('scarred', 'Siege');
        $changes = $this->campaign->mark('city', $scar, $this->at('2026-12-01'));

        self::assertSame(ChangeKind::Marked, $changes[0]->kind);
        self::assertSame($scar, $changes[0]->sticker);
        self::assertSame([$scar], $this->campaign->state('c')->stickers('city'));

        $this->conflict(fn (): mixed => $this->campaign->mark('tomb', $scar, $this->at('2026-12-02')), 'The element "tomb" is locked: only an element in play takes a sticker.');
        $this->campaign->destroy('city', $this->at('2026-12-02'));
        $this->conflict(fn (): mixed => $this->campaign->mark('city', $scar, $this->at('2026-12-03')), 'The element "city" is destroyed: only an element in play takes a sticker.');
        self::assertSame([$scar], $this->campaign->state('c')->stickers('city'), 'A sticker outlives its element.');

        $this->expectException(ElementNotFound::class);
        $this->campaign->mark('ghost', $scar, $this->at('2026-12-03'));
    }

    public function testAnElementCarriesThirtyTwoStickers(): void
    {
        for ($i = 1; $i <= 32; ++$i) {
            $this->campaign->mark('king', new Sticker('scar'), $this->at('2026-12-01'));
        }

        $this->invalid(fn (): mixed => $this->campaign->mark('king', new Sticker('scar'), $this->at('2026-12-01')), 'An element carries 32 stickers at most.');
        self::assertCount(32, $this->campaign->state('c')->stickers('king'));
    }

    public function testChangesAreDatedInOrder(): void
    {
        $this->campaign->unlock('tomb', $this->at('2026-12-08 20:00'));
        $this->campaign->unlock('cult', $this->at('2026-12-08 20:00'));

        $this->invalid(fn (): mixed => $this->campaign->unlock('crown', $this->at('2026-12-08 19:59')), 'A change is dated at or after the last one of its journal.');
        self::assertCount(2, $this->campaign->journal('c', Perspective::GameMaster));
    }

    public function testAMetConditionOpensItsEnvelopeAndUnlocksWhatItHolds(): void
    {
        $this->campaign->addEnvelope(new Envelope('fall', 'c', 'Open when the city falls', Condition::destroyed('city'), 'Ash.', ['tomb', 'cult', 'crown']));
        $this->campaign->unlock('cult', $this->at('2026-12-01'));
        $this->campaign->destroy('crown', $this->at('2026-12-01'));

        $occasion = $this->at('2026-12-08 21:00', 'The siege.');
        $changes = $this->campaign->destroy('city', $occasion);

        self::assertSame([
            [3, ChangeKind::Destroyed, 'city', null, 'The siege.'],
            [4, ChangeKind::EnvelopeOpened, 'fall', 3, ''],
            [5, ChangeKind::Unlocked, 'tomb', 4, ''],
        ], array_map(static fn (PermanentChange $change): array => [$change->sequence, $change->kind, $change->subject, $change->cause, $change->occasion->note], $changes));
        self::assertSame($occasion->at, $changes[2]->occasion->at);
        self::assertSame('member-gm', $changes[2]->occasion->by);
        self::assertSame('session-9', $changes[2]->occasion->session);
        self::assertTrue($this->campaign->state('c')->isOpened('fall'));
        self::assertSame(ElementStatus::Destroyed, $this->campaign->state('c')->status('crown'), 'An envelope leaves what was destroyed alone.');
        self::assertCount(5, $this->campaign->journal('c', Perspective::GameMaster));
    }

    public function testOpeningsCascadeInTheOrderTheEnvelopesWereSealed(): void
    {
        $this->campaign->addEnvelope(new Envelope('second', 'c', 'Open when the tomb is found', Condition::unlocked('tomb'), unlocks: ['cult']));
        $this->campaign->addEnvelope(new Envelope('waiting', 'c', 'Open when the cult falls', Condition::destroyed('cult')));
        $this->campaign->addEnvelope(new Envelope('first', 'c', 'Open when the king is scarred', Condition::marked('king', 'scarred'), unlocks: ['tomb']));
        $this->campaign->addEnvelope(new Envelope('third', 'c', 'Open when both are found', Condition::allOf(Condition::unlocked('tomb'), Condition::unlocked('cult'))));

        $changes = $this->campaign->mark('king', new Sticker('scarred'), $this->at('2026-12-01'));

        self::assertSame([
            [1, 'king', null],
            [2, 'first', 1],
            [3, 'tomb', 2],
            [4, 'second', 3],
            [5, 'cult', 4],
            [6, 'third', 5],
        ], array_map(static fn (PermanentChange $change): array => [$change->sequence, $change->subject, $change->cause], $changes));
        self::assertFalse($this->campaign->state('c')->isOpened('waiting'));
    }

    public function testTheGameMasterOpensAManualEnvelope(): void
    {
        $this->campaign->addEnvelope(new Envelope('epilogue', 'c', 'Open at the end', Condition::manual(), 'The end.', ['crown']));
        $this->campaign->addEnvelope(new Envelope('after', 'c', 'Open when the crown is found', Condition::unlocked('crown')));
        $this->campaign->destroy('city', $this->at('2026-12-01'));

        self::assertFalse($this->campaign->state('c')->isOpened('epilogue'), 'A manual envelope never opens by itself.');

        $occasion = $this->at('2026-12-08', 'Finale.');
        $changes = $this->campaign->open('epilogue', $occasion);

        self::assertSame([
            [2, ChangeKind::EnvelopeOpened, 'epilogue', null, 'Finale.'],
            [3, ChangeKind::Unlocked, 'crown', 2, ''],
            [4, ChangeKind::EnvelopeOpened, 'after', 3, ''],
        ], array_map(static fn (PermanentChange $change): array => [$change->sequence, $change->kind, $change->subject, $change->cause, $change->occasion->note], $changes));

        $this->conflict(fn (): mixed => $this->campaign->open('epilogue', $this->at('2026-12-09')), 'The envelope "epilogue" is already open.');
        $this->expectException(EnvelopeNotFound::class);
        $this->campaign->open('ghost', $this->at('2026-12-09'));
    }

    public function testAnEnvelopeOpensByHandOnlyOnceItsConditionIsMet(): void
    {
        $this->campaign->destroy('cult', $this->at('2026-12-01'));
        $this->campaign->addEnvelope(new Envelope('late', 'c', 'Open when the cult falls', Condition::destroyed('cult')));
        $this->campaign->addEnvelope(new Envelope('early', 'c', 'Open when the king falls', Condition::destroyed('king')));

        $this->conflict(fn (): mixed => $this->campaign->open('early', $this->at('2026-12-02')), 'The condition of the envelope "early" is not met.');
        self::assertSame(ChangeKind::EnvelopeOpened, $this->campaign->open('late', $this->at('2026-12-02'))[0]->kind);
    }

    public function testAnEnvelopeSealedOnAMetConditionOpensAtTheNextChange(): void
    {
        $this->campaign->destroy('cult', $this->at('2026-12-01'));
        $this->campaign->addEnvelope(new Envelope('late', 'c', 'Open when the cult falls', Condition::destroyed('cult')));

        $changes = $this->campaign->unlock('tomb', $this->at('2026-12-02'));

        self::assertSame([[2, 'tomb', null], [3, 'late', 2]], array_map(static fn (PermanentChange $change): array => [$change->sequence, $change->subject, $change->cause], $changes));
    }

    public function testTheJournalHoldsTenThousandChanges(): void
    {
        $this->campaign->addElement(new Element('wall', 'c', 'place', 'Wall', true));
        $occasion = $this->at('2026-12-01');
        $journal = [new PermanentChange('c', 1, ChangeKind::EnvelopeOpened, 'noise', $occasion)];

        for ($i = 2; $i <= 9_999; ++$i) {
            $journal[] = new PermanentChange('c', $i, ChangeKind::EnvelopeOpened, 'noise', $occasion);
        }

        $this->store->append($journal);
        $this->campaign->addEnvelope(new Envelope('fall', 'c', 'L', Condition::destroyed('city')));
        $this->invalid(fn (): mixed => $this->campaign->destroy('city', $occasion), 'The journal of a campaign holds 10000 changes at most.');
        self::assertCount(9_999, $this->store->journal('c'), 'Nothing of a refused change is kept.');

        $this->campaign->destroy('wall', $occasion);
        self::assertCount(10_000, $this->store->journal('c'));
    }

    public function testTheStoreAppendsWhereTheJournalLeftOff(): void
    {
        $occasion = $this->at('2026-12-01');
        $this->store->append([new PermanentChange('c', 1, ChangeKind::Unlocked, 'tomb', $occasion)]);
        $this->store->append([new PermanentChange('d', 1, ChangeKind::Unlocked, 'x', $occasion)]);

        foreach ([1, 3] as $sequence) {
            $this->conflict(function () use ($sequence, $occasion): void {
                $this->store->append([new PermanentChange('c', $sequence, ChangeKind::Unlocked, 'cult', $occasion)]);
            }, 'The journal of "c" has moved on: reload the campaign and try again.');
        }

        self::assertCount(1, $this->store->journal('c'));
        self::assertSame([], $this->store->journal('none'));
    }

    public function testExceptionsShareOneInterface(): void
    {
        self::assertInstanceOf(DomainException::class, LegacyConflict::because('x'));
        self::assertInstanceOf(DomainException::class, EnvelopeNotFound::withId('x'));
        self::assertInstanceOf(DomainException::class, ElementNotFound::withId('x'));
        self::assertInstanceOf(InvalidArgumentException::class, InvalidLegacyCampaign::because('x'));
    }

    private function at(string $when, string $note = ''): Occasion
    {
        return new Occasion(new DateTimeImmutable($when.' UTC'), 'member-gm', 'session-9', $note);
    }

    /**
     * @param Closure(): mixed $make
     */
    private function conflict(Closure $make, string $message): void
    {
        try {
            $make();
            self::fail('Accepted: '.$message);
        } catch (LegacyConflict $legacyConflict) {
            self::assertSame($message, $legacyConflict->getMessage());
        }
    }

    /**
     * @param Closure(): mixed $make
     */
    private function invalid(Closure $make, string $message): void
    {
        try {
            $make();
            self::fail('Accepted: '.$message);
        } catch (InvalidLegacyCampaign $invalidLegacyCampaign) {
            self::assertSame($message, $invalidLegacyCampaign->getMessage());
        }
    }
}
