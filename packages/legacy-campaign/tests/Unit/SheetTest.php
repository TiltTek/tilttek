<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\ElementStatus;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\EnvelopeView;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Sheet;
use Tilttek\LegacyCampaign\SheetElement;
use Tilttek\LegacyCampaign\Sticker;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

#[CoversClass(LegacyCampaign::class)]
#[CoversClass(Sheet::class)]
#[CoversClass(SheetElement::class)]
#[CoversClass(EnvelopeView::class)]
final class SheetTest extends TestCase
{
    private LegacyCampaign $campaign;

    private Sticker $scar;

    #[Override]
    protected function setUp(): void
    {
        $this->campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $this->scar = new Sticker('scarred', 'Siege');

        foreach ([
            new Element('city', 'c', 'city', 'Port Alder', true),
            new Element('tomb', 'c', 'place', 'The tomb'),
            new Element('cult', 'c', 'faction', 'The cult'),
            new Element('heir', 'c', 'npc', 'The heir'),
            new Element('crown', 'c', 'item', 'The crown'),
        ] as $element) {
            $this->campaign->addElement($element);
        }

        $this->campaign->addEnvelope(new Envelope('fall', 'c', 'Open when the city falls', Condition::destroyed('city'), 'Ash.', ['heir', 'tomb']));
        $this->campaign->addEnvelope(new Envelope('end', 'c', 'Open at the end', Condition::manual(), 'The end.', ['crown']));

        $this->campaign->mark('city', $this->scar, $this->at('2026-12-01 20:00'));
        $this->campaign->destroy('heir', $this->at('2026-12-02 20:00'));
        $this->campaign->destroy('city', $this->at('2026-12-08 20:00'));
    }

    public function testTheGameMasterSeesEverything(): void
    {
        $sheet = $this->campaign->sheet('c', Perspective::GameMaster);

        self::assertSame('c', $sheet->campaign);
        self::assertSame(Perspective::GameMaster, $sheet->perspective);
        self::assertSame([
            ['city', ElementStatus::Destroyed],
            ['tomb', ElementStatus::Unlocked],
            ['cult', ElementStatus::Locked],
            ['heir', ElementStatus::Destroyed],
            ['crown', ElementStatus::Locked],
        ], array_map(static fn (SheetElement $line): array => [$line->element->id, $line->status], $sheet->elements));
        self::assertSame([$this->scar], $sheet->elements[0]->stickers);
        self::assertSame(['city', 'heir'], $this->ids($sheet->withStatus(ElementStatus::Destroyed)));
        self::assertSame(['cult', 'crown'], $this->ids($sheet->withStatus(ElementStatus::Locked)));

        [$fall, $end] = $sheet->envelopes;
        self::assertSame('fall', $fall->id);
        self::assertSame('Open when the city falls', $fall->label);
        self::assertTrue($fall->opened);
        self::assertSame('Ash.', $fall->content);
        self::assertSame(['heir', 'tomb'], $fall->unlocks);
        self::assertSame(['kind' => 'destroyed', 'element' => 'city'], $fall->condition?->jsonSerialize());
        self::assertFalse($end->opened);
        self::assertSame('The end.', $end->content, 'The game master reads a sealed envelope.');
        self::assertSame(['crown'], $end->unlocks);
        self::assertTrue($end->condition?->isManual());
        self::assertSame([$fall], $sheet->opened());
        self::assertSame([$end], $sheet->sealed());

        self::assertSame(5, $sheet->changes);
        self::assertEquals(new DateTimeImmutable('2026-12-08 20:00 UTC'), $sheet->changedAt);
    }

    public function testThePlayersSeeOnlyWhatTheTableHasUnlocked(): void
    {
        $sheet = $this->campaign->sheet('c', Perspective::Players);

        self::assertSame(Perspective::Players, $sheet->perspective);
        self::assertSame(['city', 'tomb'], $this->ids($sheet->elements), 'The heir, destroyed in its box, never shows.');
        self::assertSame([], $sheet->withStatus(ElementStatus::Locked));

        [$fall, $end] = $sheet->envelopes;
        self::assertTrue($fall->opened);
        self::assertSame('Ash.', $fall->content);
        self::assertSame(['tomb'], $fall->unlocks);
        self::assertNull($fall->condition);
        self::assertSame('Open at the end', $end->label);
        self::assertFalse($end->opened);
        self::assertNull($end->content);
        self::assertSame([], $end->unlocks);
        self::assertNull($end->condition);

        self::assertSame(4, $sheet->changes);
        self::assertSame(
            [[1, 'city'], [3, 'city'], [4, 'fall'], [5, 'tomb']],
            array_map(static fn (PermanentChange $change): array => [$change->sequence, $change->subject], $this->campaign->journal('c', Perspective::Players)),
        );
        self::assertCount(5, $this->campaign->journal('c', Perspective::GameMaster));
    }

    public function testTheLastChangeAPerspectiveReadsDatesItsSheet(): void
    {
        $this->campaign->destroy('cult', $this->at('2026-12-09 20:00'));

        self::assertEquals(new DateTimeImmutable('2026-12-08 20:00 UTC'), $this->campaign->sheet('c', Perspective::Players)->changedAt);
        self::assertEquals(new DateTimeImmutable('2026-12-09 20:00 UTC'), $this->campaign->sheet('c', Perspective::GameMaster)->changedAt);
    }

    public function testASheetSortsItsLines(): void
    {
        $sealed = new EnvelopeView('a', 'A', false, null, [], null);
        $opened = new EnvelopeView('b', 'B', true, 'B.', [], null);
        $locked = new SheetElement(new Element('x', 'c', 'item', 'X'), ElementStatus::Locked, []);
        $unlocked = new SheetElement(new Element('y', 'c', 'item', 'Y'), ElementStatus::Unlocked, []);
        $sheet = new Sheet('c', Perspective::GameMaster, [$locked, $unlocked], [$sealed, $opened], 0, null, 0);

        self::assertSame([$opened], $sheet->opened());
        self::assertSame([$sealed], $sheet->sealed());
        self::assertSame([$unlocked], $sheet->withStatus(ElementStatus::Unlocked));
        self::assertSame([$locked], $sheet->withStatus(ElementStatus::Locked));
    }

    public function testAnEmptyCampaignHasAnEmptySheet(): void
    {
        $sheet = $this->campaign->sheet('none', Perspective::GameMaster);

        self::assertSame([], $sheet->elements);
        self::assertSame([], $sheet->envelopes);
        self::assertSame(0, $sheet->changes);
        self::assertNull($sheet->changedAt);
        self::assertNull($sheet->jsonSerialize()['changedAt']);
    }

    public function testTheExportCarriesTheSheetAndTheJournalOfItsPerspective(): void
    {
        $export = json_decode(json_encode($this->campaign->export('c', Perspective::Players), \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame([
            'format' => 'tilttek.legacy-campaign/1',
            'sheet' => [
                'campaign' => 'c',
                'perspective' => 'players',
                'elements' => [
                    ['id' => 'city', 'kind' => 'city', 'name' => 'Port Alder', 'unlockedFromStart' => true, 'status' => 'destroyed', 'stickers' => [['slug' => 'scarred', 'text' => 'Siege']]],
                    ['id' => 'tomb', 'kind' => 'place', 'name' => 'The tomb', 'unlockedFromStart' => false, 'status' => 'unlocked', 'stickers' => []],
                ],
                'envelopes' => [
                    ['id' => 'fall', 'label' => 'Open when the city falls', 'opened' => true, 'content' => 'Ash.', 'unlocks' => ['tomb'], 'condition' => null],
                    ['id' => 'end', 'label' => 'Open at the end', 'opened' => false, 'content' => null, 'unlocks' => [], 'condition' => null],
                ],
                'changes' => 4,
                'changedAt' => '2026-12-08T20:00:00.000+00:00',
                'week' => 0,
            ],
            'journal' => [
                ['sequence' => 1, 'kind' => 'marked', 'subject' => 'city', 'sticker' => ['slug' => 'scarred', 'text' => 'Siege'], 'cause' => null, 'week' => null, 'at' => '2026-12-01T20:00:00.000+00:00', 'by' => 'member-gm', 'session' => null, 'dueSession' => null, 'note' => ''],
                ['sequence' => 3, 'kind' => 'destroyed', 'subject' => 'city', 'sticker' => null, 'cause' => null, 'week' => null, 'at' => '2026-12-08T20:00:00.000+00:00', 'by' => 'member-gm', 'session' => null, 'dueSession' => null, 'note' => ''],
                ['sequence' => 4, 'kind' => 'envelope-opened', 'subject' => 'fall', 'sticker' => null, 'cause' => 3, 'week' => null, 'at' => '2026-12-08T20:00:00.000+00:00', 'by' => 'member-gm', 'session' => null, 'dueSession' => null, 'note' => ''],
                ['sequence' => 5, 'kind' => 'unlocked', 'subject' => 'tomb', 'sticker' => null, 'cause' => 4, 'week' => null, 'at' => '2026-12-08T20:00:00.000+00:00', 'by' => 'member-gm', 'session' => null, 'dueSession' => null, 'note' => ''],
            ],
        ], $export);

        $master = $this->campaign->export('c', Perspective::GameMaster);
        self::assertSame(Perspective::GameMaster, $master['sheet']->perspective);
        self::assertCount(5, $master['journal']);
    }

    /**
     * @param list<SheetElement> $lines
     *
     * @return list<string>
     */
    private function ids(array $lines): array
    {
        return array_map(static fn (SheetElement $line): string => $line->element->id, $lines);
    }

    private function at(string $when): Occasion
    {
        return new Occasion(new DateTimeImmutable($when.' UTC'), 'member-gm');
    }
}
