<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use DateTimeImmutable;
use JsonException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\ElementStatus;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\LegacyCampaignExceptionInterface;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

/**
 * The examples of the README and of doc/legacy-campaign.md, one after the other, as they are written there.
 */
#[CoversNothing]
final class DocumentationTest extends TestCase
{
    public function testTheExamplesRunAsWritten(): void
    {
        $now = new DateTimeImmutable('2026-12-10 UTC');
        $store = new InMemoryLegacyCampaignStore();
        $elsewhere = new LegacyCampaign(new InMemoryLegacyCampaignStore());

        $campaign = new LegacyCampaign($store);

        $campaign->addElement(new Element('port-alder', 'campaign-7', 'city', 'Port Alder', unlockedFromStart: true));
        $campaign->addElement(new Element('old-tomb', 'campaign-7', 'place', 'The old tomb'));
        $campaign->addEnvelope(new Envelope('fall', 'campaign-7', 'Open when the city falls', Condition::destroyed('port-alder'), 'Ash covers the bay.', ['old-tomb']));

        $changes = $campaign->destroy('port-alder', new Occasion($now, 'member-gm', 'session-9', 'The siege.'));
        self::assertCount(3, $changes);

        $sheet = $campaign->sheet('campaign-7', Perspective::Players);
        self::assertCount(1, $sheet->withStatus(ElementStatus::Unlocked));

        $campaign->addEnvelope(new Envelope('thaw', 'campaign-7', 'Open in week 2', Condition::week(2), 'The pass is clear.'));
        $campaign->startNextWeek('campaign-7', new Occasion($now, 'member-gm', 'session-9'));
        self::assertCount(2, $campaign->startNextWeek('campaign-7', new Occasion($now, 'member-gm', 'session-9')));
        self::assertSame(2, $campaign->state('campaign-7')->week());

        $json = json_encode($campaign->export('campaign-7', Perspective::GameMaster), \JSON_THROW_ON_ERROR);

        try {
            $export = CampaignExport::read(json_decode($json, true, flags: \JSON_THROW_ON_ERROR));
            $state = $elsewhere->restore($export);
        } catch (JsonException|LegacyCampaignExceptionInterface $exception) {
            self::fail($exception->getMessage());
        }

        self::assertEquals($campaign->state('campaign-7'), $state);
    }

    public function testAForgottenStepIsCaughtUp(): void
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
        $campaign->addElement(new Element('old-tomb', 'campaign-7', 'place', 'The old tomb'));

        $changes = $campaign->unlock('old-tomb', new Occasion(new DateTimeImmutable('2026-12-10 UTC'), 'member-gm', 'session-9', 'We forgot it.', dueSession: 'session-7'));

        self::assertTrue($changes[0]->occasion->isCatchUp());
    }
}
