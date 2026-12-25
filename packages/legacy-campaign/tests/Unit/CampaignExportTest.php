<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\ElementStatus;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\Internal\Record;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Sticker;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;
use Tilttek\LegacyCampaign\Tests\Unit\Fixture\Exports;

#[CoversClass(CampaignExport::class)]
#[CoversClass(Record::class)]
#[CoversClass(Condition::class)]
#[CoversClass(LegacyCampaign::class)]
final class CampaignExportTest extends TestCase
{
    private const string AT = '2026-12-08T20:00:00.250+00:00';

    private const string GAP = 'The journal of an export is numbered from 1 without gaps, and dated in order.';

    private const string SHEET = 'The sheet of the export does not stand where its journal leads.';

    public function testACampaignComesBackByteForByte(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());

        foreach (['city' => true, 'king' => true, 'relic' => true, 'tomb' => false, 'crown' => false, 'cult' => false, 'heir' => false, 'gate' => false] as $id => $unlocked) {
            $campaign->addElement(new Element($id, 'c', 'thing', 'Élément '.$id, $unlocked));
        }

        $campaign->addEnvelope(new Envelope('found', 'c', 'L', Condition::allOf(Condition::unlocked('tomb'), Condition::week(1)), unlocks: ['cult']));
        $campaign->addEnvelope(new Envelope('fall', 'c', 'L', Condition::destroyed('city'), "Ash.\r\nSilence.", ['tomb', 'heir', 'crown']));
        $campaign->addEnvelope(new Envelope('end', 'c', 'L', Condition::manual(), 'The end.'));

        for ($i = 0; $i < 32; ++$i) {
            $campaign->mark('king', new Sticker(1 === $i % 16 ? 'scarred' : 'scar-'.$i, 'N° '.$i), $this->occasion('2026-12-01 20:00:00.123456 UTC'));
        }

        $campaign->destroy('heir', $this->occasion('2026-12-02 20:00+05:30'));
        $campaign->destroy('relic', $this->occasion('2026-12-02 20:00 UTC'));
        $campaign->startNextWeek('c', $this->occasion('2026-12-03 20:00 UTC'));
        $campaign->destroy('city', $this->occasion('2026-12-04 20:00 UTC', 'The siege.'));
        $campaign->addEnvelope(new Envelope('late', 'c', 'L', Condition::destroyed('relic')));
        $campaign->open('late', $this->occasion('2026-12-05 20:00 UTC', 'At last.'));
        $campaign->unlock('gate', new Occasion(new DateTimeImmutable('2026-12-06 UTC'), 'member-gm', null, 'Forgotten.', 'session-2'));

        $json = Exports::json($campaign, 'c');
        $export = CampaignExport::read(json_decode($json, true, 512, \JSON_THROW_ON_ERROR));
        $restored = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $state = $restored->restore($export);

        self::assertSame('c', $export->campaign);
        self::assertSame(range(0, 7), array_keys($export->elements));
        self::assertSame(range(0, 3), array_keys($export->envelopes));
        self::assertSame($json, Exports::json($restored, 'c'));
        self::assertSame(43, $state->sequence());
        self::assertEquals($restored->state('c'), $state);
        self::assertSame('+05:30', $export->journal[32]->occasion->at->format('P'));

        self::assertSame(44, $restored->open('end', $this->occasion('2026-12-07 UTC'))[0]->sequence, 'A campaign brought back goes on.');
    }

    public function testACampaignNotBegunComesBackToo(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $campaign->addElement(new Element('city', 'c', 'city', 'Port Alder'));

        $restored = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $state = $restored->restore(CampaignExport::read(Exports::decoded($campaign, 'c')));

        self::assertNull($state->changedAt());
        self::assertSame(ElementStatus::Locked, $state->status('city'));
        self::assertSame(Exports::json($campaign, 'c'), Exports::json($restored, 'c'));
        self::assertSame([], CampaignExport::read(Exports::decoded($campaign, 'empty'))->elements);
    }

    public function testTheLastYearIsReadBack(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $campaign->addElement(new Element('city', 'c', 'city', 'Port Alder'));
        $campaign->unlock('city', $this->occasion('9999-12-31 23:59:59.999 UTC'));

        self::assertSame('9999', CampaignExport::read(Exports::decoded($campaign, 'c'))->journal[0]->occasion->at->format('Y'));
    }

    public function testARefusedRestorationWritesNothing(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $campaign->addElement(new Element('left', 'c', 'npc', 'Left'));

        try {
            $campaign->restore(CampaignExport::read(Exports::story()));
            self::fail('A campaign is restored over itself.');
        } catch (LegacyConflict $legacyConflict) {
            self::assertStringStartsWith('The campaign "c" has already begun', $legacyConflict->getMessage());
        }

        self::assertCount(1, $campaign->sheet('c', Perspective::GameMaster)->elements);
    }

    public function testTheLargestCampaignIsRead(): void
    {
        $elements = [];
        $occasion = $this->occasion('2026-12-01 UTC');
        $journal = [new PermanentChange('c', 1, ChangeKind::Marked, 'e0', $occasion, new Sticker('scar'))];

        for ($i = 0; $i < 1_000; ++$i) {
            $elements[] = new Element('e'.$i, 'c', 'item', 'Item', true);
        }

        for ($i = 1; $i < 10_000; ++$i) {
            $journal[] = new PermanentChange('c', $i + 1, ChangeKind::Marked, 'e'.intdiv($i, 32), $occasion, new Sticker('scar'));
        }

        $store = new InMemoryLegacyCampaignStore();
        array_walk($elements, $store->saveElement(...));

        for ($i = 0; $i < 200; ++$i) {
            $store->saveEnvelope(new Envelope('v'.$i, 'c', 'L', Condition::manual(), unlocks: array_map(static fn (int $id): string => 'e'.$id, range(0, 63))));
        }

        $store->append($journal);

        self::assertCount(10_000, CampaignExport::read(Exports::decoded(new LegacyCampaign($store), 'c'))->journal);
    }

    public function testOnlyTheExportOfTheGameMasterIsRead(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());

        foreach ([null, 'text', 12, true] as $scalar) {
            $this->refused($scalar, 'An export is an object, decoded into an array.');
        }

        $this->refused(Exports::decoded($campaign, 'c', Perspective::Players), 'Only the export of the game master holds the whole campaign.');
        $this->refused(Exports::with(Exports::story(), 'format', 'tilttek.legacy-campaign/2'), 'An export is read in the format "tilttek.legacy-campaign/1" only.');
        $this->refused([], '"format" is missing, or is not a text.');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function values(): iterable
    {
        foreach ([
            'a text' => ['format', 'sheet.perspective', 'sheet.campaign', 'sheet.elements.3.id', 'sheet.elements.3.kind', 'sheet.elements.3.name', 'sheet.elements.3.status', 'sheet.envelopes.1.id', 'sheet.envelopes.1.label', 'sheet.envelopes.1.content', 'sheet.envelopes.1.condition.kind', 'sheet.envelopes.1.condition.element', 'sheet.envelopes.3.condition.terms.1.sticker', 'sheet.elements.1.stickers.0.slug', 'sheet.elements.1.stickers.0.text', 'journal.0.kind', 'journal.0.subject', 'journal.0.sticker.slug', 'journal.0.sticker.text', 'journal.0.at', 'journal.0.by', 'journal.0.session', 'journal.0.dueSession', 'journal.0.note', 'sheet.changedAt'],
            'a whole number' => ['sheet.changes', 'sheet.week', 'journal.0.sequence', 'journal.0.cause', 'journal.0.week', 'sheet.envelopes.3.condition.terms.0.week'],
            'true or false' => ['sheet.elements.3.unlockedFromStart', 'sheet.envelopes.1.opened'],
            'an object' => ['sheet', 'sheet.envelopes.1.condition', 'journal.0.sticker'],
            'a list of 1000 at most' => ['sheet.elements'],
            'a list of 200 at most' => ['sheet.envelopes'],
            'a list of 10000 at most' => ['journal'],
            'a list of 64 at most' => ['sheet.envelopes.1.unlocks'],
            'a list of 32 at most' => ['sheet.elements.1.stickers'],
        ] as $expected => $paths) {
            foreach ($paths as $path) {
                yield $path => [$path, $expected];
            }
        }
    }

    #[DataProvider('values')]
    public function testARefusalNamesTheValueMissingOrOfAnotherType(string $path, string $expected): void
    {
        $message = \sprintf('"%s" is missing, or is not %s.', $path, $expected);

        $this->refused(Exports::without(Exports::story(), $path), $message);
        $this->refused(Exports::with(Exports::story(), $path, 1.5), $message);
    }

    public function testAListIsNeitherAnObjectNorTooLong(): void
    {
        foreach (['sheet.elements' => 1_000, 'sheet.envelopes' => 200, 'journal' => 10_000, 'sheet.envelopes.1.unlocks' => 64, 'sheet.elements.1.stickers' => 32] as $path => $max) {
            $message = \sprintf('"%s" is missing, or is not a list of %d at most.', $path, $max);

            $this->refused(Exports::with(Exports::story(), $path, array_fill(0, $max + 1, [])), $message);
            $this->refused(Exports::with(Exports::story(), $path, ['first' => []]), $message);
        }

        $this->refused(Exports::with(Exports::story(), 'sheet.elements.2', 'tomb'), '"sheet.elements.2" is missing, or is not an object.');
        $this->refused(Exports::with(Exports::story(), 'sheet.envelopes.1.unlocks', ['tomb', 3]), '"sheet.envelopes.1.unlocks.1" is missing, or is not a text.');
    }

    public function testADateIsReadOnlyAsItIsWritten(): void
    {
        foreach (['2026-02-30T20:00:00.000+00:00', '2026-12-08T24:00:00.000+00:00', '2026-13-08T20:00:00.000+00:00', '2026-12-08T20:00:00+00:00', '2026-12-08T20:00:00.000Z', "2026-12-08T20:00:00.000+00:00\0", "2026-12-08T20:00:00.000+00:00\n", ' 2026-12-08T20:00:00.000+00:00', 'tomorrow', ''] as $date) {
            $this->refused(Exports::with(Exports::story(), 'journal.0.at', $date), '"journal.0.at" is missing, or is not a date with its milliseconds and its offset.');
        }
    }

    public function testIdentifiersAreHeldOnceAndKnown(): void
    {
        $this->refused(Exports::with(Exports::story(), 'sheet.elements.5.id', 'city'), 'The export holds the element "city" twice.');
        $this->refused(Exports::with(Exports::story(), 'sheet.envelopes.3.id', 'fall'), 'The export holds the envelope "fall" twice.');
        $this->refused(Exports::with(Exports::story(), 'sheet.envelopes.0.unlocks', ['tomb', 'ghost']), 'The envelope "fall" names the element "ghost", which the export does not hold.');
        $this->refused(Exports::with(Exports::story(), 'sheet.envelopes.0.condition.element', 'ghost'), 'The envelope "fall" names the element "ghost", which the export does not hold.');
        $this->refused(Exports::with(Exports::story(), 'sheet.campaign', 'a b'), 'The identifier of a campaign is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->refused(Exports::with(Exports::story(), 'journal.0.kind', 'erased'), 'The kind of a change is not one the library knows.');
    }

    public function testTheJournalIsNumberedAndDatedInOrder(): void
    {
        $story = Exports::story();

        $this->refused(Exports::with($story, 'journal.0.sequence', 2), self::GAP);
        $this->refused(Exports::with($story, 'journal.6.sequence', 8), self::GAP);
        $this->refused(Exports::with($story, 'journal.6.sequence', 6), self::GAP);
        $this->refused(Exports::with($story, 'journal.6.at', '2026-12-08T20:00:00.249+00:00'), self::GAP);
        $this->refused(Exports::with($story, 'journal.6.at', '2026-12-08T20:00:00.250+00:01'), self::GAP);
    }

    /**
     * @return iterable<string, array{int, array<string, mixed>}> the change falsified, and its values
     */
    public static function falsifiedChanges(): iterable
    {
        $sticker = ['slug' => 'scarred', 'text' => ''];
        $byHand = ['cause' => null, 'week' => null, 'sticker' => null];

        yield 'a sticker on a locked element' => [1, ['subject' => 'tomb']];
        yield 'an element the export does not hold' => [1, ['subject' => 'ghost']];
        yield 'an envelope the export does not hold' => [1, [...$byHand, 'kind' => 'envelope-opened', 'subject' => 'ghost']];
        yield 'an envelope opened before its condition is met' => [1, [...$byHand, 'kind' => 'envelope-opened', 'subject' => 'fall']];
        yield 'a destruction that follows from another change' => [2, ['cause' => 1, 'note' => '']];
        yield 'an opening with a note of its own' => [3, ['note' => 'By hand.']];
        yield 'an opening by another member' => [3, ['by' => 'member-other']];
        yield 'an opening in another session' => [3, ['session' => null]];
        yield 'an opening on another date' => [3, ['at' => '2026-12-08T20:00:00.251+00:00']];
        yield 'an opening caught up' => [3, ['dueSession' => 'session-7']];
        yield 'an unlocking that follows from a change that is no opening' => [4, ['cause' => 2]];
        yield 'an unlocking that follows from another unlocking' => [5, ['cause' => 4]];
        yield 'an unlocking of what the envelope does not hold' => [4, ['subject' => 'gate']];
        yield 'an opening that does not follow the line before it' => [6, ['cause' => 4]];
        yield 'an opening whose cause is the one of the line before it' => [6, ['cause' => 3]];
        yield 'an element unlocked twice' => [7, [...$byHand, 'kind' => 'unlocked', 'subject' => 'tomb']];
        yield 'an element destroyed twice' => [7, [...$byHand, 'kind' => 'destroyed', 'subject' => 'city']];
        yield 'a destroyed element unlocked' => [7, [...$byHand, 'kind' => 'unlocked', 'subject' => 'city']];
        yield 'a sticker on a destroyed element' => [7, [...$byHand, 'kind' => 'marked', 'subject' => 'city', 'sticker' => $sticker]];
        yield 'a sticker that follows from another change' => [7, [...$byHand, 'kind' => 'marked', 'subject' => 'king', 'sticker' => $sticker, 'cause' => 6]];
        yield 'an envelope opened twice' => [7, [...$byHand, 'kind' => 'envelope-opened', 'subject' => 'fall']];
        yield 'an envelope opened before its week' => [7, [...$byHand, 'kind' => 'envelope-opened', 'subject' => 'thaw']];
        yield 'a week passed over' => [7, ['week' => 2]];
        yield 'a week that follows from another change' => [7, ['cause' => 6]];
        yield 'a week started again' => [8, [...$byHand, 'kind' => 'week-started', 'subject' => 'c', 'week' => 1]];
        yield 'a manual envelope that opens by itself' => [8, ['cause' => 7, 'note' => '']];
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('falsifiedChanges')]
    public function testAChangeTheRulesRefuseIsRefused(int $sequence, array $values): void
    {
        $export = Exports::story();

        foreach ($values as $key => $value) {
            $export = Exports::with($export, \sprintf('journal.%d.%s', $sequence - 1, $key), $value);
        }

        $this->refused($export, \sprintf('The change %d of the export is not one its campaign could have taken.', $sequence));
    }

    public function testAnEnvelopeUnlocksWhatItHoldsAtOnceOrNever(): void
    {
        $export = Exports::with(Exports::story(), 'sheet.envelopes.0.unlocks', ['tomb', 'crown', 'gate']);
        $this->refused($export, self::SHEET);

        foreach (['kind' => 'unlocked', 'subject' => 'gate', 'week' => null, 'cause' => 3] as $key => $value) {
            $export = Exports::with($export, 'journal.6.'.$key, $value);
        }

        $this->refused($export, 'The change 7 of the export is not one its campaign could have taken.');

        // The same line right after the envelope "end", which unlocked "cult": another cause than the one before it.
        $export = Exports::with(Exports::story(), 'sheet.envelopes.0.unlocks', ['tomb', 'crown', 'gate']);
        $export = Exports::with($export, 'journal.9', ['sequence' => 10, 'kind' => 'unlocked', 'subject' => 'gate', 'sticker' => null, 'cause' => 3, 'week' => null, 'at' => self::AT, 'by' => 'member-gm', 'session' => 'session-9', 'dueSession' => null, 'note' => '']);
        $this->refused($export, 'The change 10 of the export is not one its campaign could have taken.');
    }

    public function testAnElementTakesThirtyTwoStickersInAnExportToo(): void
    {
        $export = Exports::story();
        $mark = ['kind' => 'marked', 'subject' => 'king', 'sticker' => ['slug' => 'scarred', 'text' => ''], 'cause' => null, 'week' => null, 'at' => self::AT, 'by' => 'member-gm', 'session' => null, 'dueSession' => null, 'note' => ''];

        for ($sequence = 10; $sequence <= 41; ++$sequence) {
            $export = Exports::with($export, 'journal.'.($sequence - 1), ['sequence' => $sequence, ...$mark]);
        }

        $this->refused($export, 'The change 41 of the export is not one its campaign could have taken.');
    }

    public function testNoWeekStartsInAnEmptyCampaign(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $campaign->addEnvelope(new Envelope('alone', 'c', 'L', Condition::manual()));
        $campaign->startNextWeek('c', $this->occasion('2026-12-01 UTC'));

        $export = Exports::decoded($campaign, 'c');

        self::assertCount(1, CampaignExport::read($export)->journal);
        $this->refused(Exports::with($export, 'sheet.envelopes', []), 'The change 1 of the export is not one its campaign could have taken.');
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function falsifiedSheets(): iterable
    {
        yield 'the count of changes' => ['sheet.changes', 8];
        yield 'the week' => ['sheet.week', 2];
        yield 'the date' => ['sheet.changedAt', '2026-12-08T20:00:00.251+00:00'];
        yield 'no date' => ['sheet.changedAt', null];
        yield 'the status of the first element' => ['sheet.elements.0.status', 'unlocked'];
        yield 'the status of the last element' => ['sheet.elements.5.status', 'unlocked'];
        yield 'an unknown status' => ['sheet.elements.5.status', 'lost'];
        yield 'the slug of a sticker' => ['sheet.elements.1.stickers.0.slug', 'crowned'];
        yield 'the text of a sticker' => ['sheet.elements.1.stickers.0.text', ''];
        yield 'a sticker lost' => ['sheet.elements.1.stickers', []];
        yield 'a sticker never put on' => ['sheet.elements.0.stickers', [['slug' => 'scarred', 'text' => '']]];
        yield 'an open envelope said sealed' => ['sheet.envelopes.0.opened', false];
        yield 'a sealed envelope said open' => ['sheet.envelopes.3.opened', true];
        yield 'an element started in play' => ['sheet.elements.5.unlockedFromStart', true];
    }

    #[DataProvider('falsifiedSheets')]
    public function testASheetThatDisagreesWithItsJournalIsRefused(string $path, mixed $value): void
    {
        $this->refused(Exports::with(Exports::story(), $path, $value), self::SHEET);
    }

    public function testTheStickersOfASheetKeepTheirOrder(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $campaign->addElement(new Element('king', 'c', 'npc', 'The king', true));
        $campaign->mark('king', new Sticker('scarred'), $this->occasion('2026-12-01 UTC'));
        $campaign->mark('king', new Sticker('crowned'), $this->occasion('2026-12-01 UTC'));

        $this->refused(Exports::with(Exports::decoded($campaign, 'c'), 'sheet.elements.0.stickers', [['slug' => 'crowned', 'text' => ''], ['slug' => 'scarred', 'text' => '']]), self::SHEET);
    }

    private function occasion(string $at, string $note = ''): Occasion
    {
        return new Occasion(new DateTimeImmutable($at), 'member-gm', 'session-9', $note);
    }

    private function refused(mixed $export, string $message): void
    {
        try {
            CampaignExport::read($export);
            self::fail('Accepted: '.$message);
        } catch (InvalidLegacyCampaign $invalidLegacyCampaign) {
            self::assertSame($message, $invalidLegacyCampaign->getMessage());
        }
    }
}
