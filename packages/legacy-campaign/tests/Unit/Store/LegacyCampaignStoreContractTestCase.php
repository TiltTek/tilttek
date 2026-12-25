<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit\Store;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Contract\LegacyCampaignStoreInterface;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Tests\Unit\Fixture\Exports;

/**
 * What every store of a legacy campaign keeps to.
 */
abstract class LegacyCampaignStoreContractTestCase extends TestCase
{
    abstract protected function store(): LegacyCampaignStoreInterface;

    public function testAnIdentifierIsNeverWrittenOver(): void
    {
        $store = $this->store();
        $store->saveElement(new Element('king', 'c', 'npc', 'The king'));
        $store->saveEnvelope(new Envelope('fall', 'c', 'First', Condition::manual()));

        foreach (['c', 'd'] as $campaign) {
            $this->conflict(static fn () => $store->saveElement(new Element('king', $campaign, 'npc', 'Another')), 'An element "king" already exists.');
            $this->conflict(static fn () => $store->saveEnvelope(new Envelope('fall', $campaign, 'Another', Condition::manual())), 'An envelope "fall" already exists.');
        }

        self::assertSame('The king', $store->element('king')?->name);
        self::assertSame('First', $store->envelope('fall')?->label);
        self::assertSame([], $store->elements('d'));
        self::assertSame([], $store->envelopes('d'));
    }

    public function testIdentifiersAreToldApartByCase(): void
    {
        $store = $this->store();

        foreach (['king', 'King'] as $id) {
            $store->saveElement(new Element($id, 'c', 'npc', $id));
            $store->saveEnvelope(new Envelope($id, 'c', $id, Condition::manual()));
        }

        self::assertSame('King', $store->element('King')?->name);
        self::assertSame('king', $store->envelope('king')?->label);
        self::assertSame(['king', 'King'], array_column($store->elements('c'), 'id'));
        self::assertNull($store->element('KING'));
    }

    public function testACampaignIsRestoredWhole(): void
    {
        $store = $this->store();
        $store->saveElement(new Element('elsewhere', 'd', 'city', 'Elsewhere'));
        $store->saveEnvelope(new Envelope('other', 'd', 'L', Condition::manual()));

        $export = CampaignExport::read(Exports::story());

        $store->restore($export);

        self::assertEquals($export->elements, $store->elements('c'));
        self::assertEquals($export->envelopes, $store->envelopes('c'));
        self::assertEquals($export->journal, $store->journal('c'));
        self::assertNotNull($store->element('elsewhere'));
        self::assertNotNull($store->envelope('other'));
    }

    public function testACampaignIsRestoredOnlyWhereNothingOfItIsLeft(): void
    {
        $occasion = new Occasion(new DateTimeImmutable('2026-12-01 UTC'), 'm');

        foreach ([
            static fn (LegacyCampaignStoreInterface $store) => $store->saveElement(new Element('left', 'c', 'npc', 'Left')),
            static fn (LegacyCampaignStoreInterface $store) => $store->saveEnvelope(new Envelope('left', 'c', 'Left', Condition::manual())),
            static fn (LegacyCampaignStoreInterface $store) => $store->append([new PermanentChange('c', 1, ChangeKind::WeekStarted, 'c', $occasion, week: 1)]),
        ] as $leave) {
            $store = $this->store();
            $leave($store);
            $left = [$store->elements('c'), $store->envelopes('c'), $store->journal('c')];

            $this->conflict(static fn () => $store->restore(CampaignExport::read(Exports::story())), 'The campaign "c" has already begun: an export is restored where nothing of it is left.');
            self::assertEquals($left, [$store->elements('c'), $store->envelopes('c'), $store->journal('c')]);
        }
    }

    public function testACampaignIsNotRestoredOverTheIdentifiersOfAnother(): void
    {
        foreach ([
            static fn (LegacyCampaignStoreInterface $store) => $store->saveElement(new Element('gate', 'd', 'npc', 'Theirs')),
            static fn (LegacyCampaignStoreInterface $store) => $store->saveEnvelope(new Envelope('thaw', 'd', 'Theirs', Condition::manual())),
        ] as $take) {
            $store = $this->store();
            $take($store);

            $this->conflict(static fn () => $store->restore(CampaignExport::read(Exports::story())), 'Another campaign already uses an identifier of "c".');
            self::assertSame([[], [], []], [$store->elements('c'), $store->envelopes('c'), $store->journal('c')]);
        }
    }

    /**
     * @param Closure(): mixed $write
     */
    private function conflict(Closure $write, string $message): void
    {
        try {
            $write();
            self::fail('Accepted: '.$message);
        } catch (LegacyConflict $legacyConflict) {
            self::assertSame($message, $legacyConflict->getMessage());
        }
    }
}
