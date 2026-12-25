<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use DateTimeZone;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Infrastructure\Privacy\LookingForGroupPrivacy;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(LookingForGroupPrivacy::class)]
#[UsesNamespace('Tilttek\LookingForGroupBundle')]
#[UsesNamespace('Tilttek\LookingForGroup')]
final class LookingForGroupPrivacyTest extends TestCase
{
    public function testTheExportGivesWhatTheMemberWroteAndNotWhatTheyReceived(): void
    {
        $site = Site::onDoctrine();
        $site->publish('12', 'gm', new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), true, [SafetyTool::XCard], Availability::in(new DateTimeZone('America/Toronto'), [WeeklySlot::on(4, '19:00', '23:00')]), GameFormat::Campaign, 'first-steps'));
        $site->oneShot('T-2', 'other');
        $site->apply('12', 'R-1', 'pl', 'For the game master.');
        $site->apply('T-2', 'R-2', 'gm', 'Hello');

        self::assertSame([
            'posts' => [[
                'listing' => '12',
                'kind' => 'table',
                'systems' => ['srd-5.2'],
                'languages' => ['fr'],
                'seats' => 4,
                'for_beginners' => true,
                'safety_tools' => [SafetyTool::XCard->value],
                'format' => 'campaign',
                'template' => 'first-steps',
                'availability' => ['time_zone' => 'America/Toronto', 'slots' => [['day' => 4, 'start_minute' => 1_140, 'end_minute' => 1_380]]],
            ]],
            'applications' => [['response' => 'R-2', 'listing' => 'T-2', 'written_at' => '2026-12-09T12:02:00+00:00', 'message' => 'Hello']],
        ], new LookingForGroupPrivacy($site->records)->export(DataSubject::fromString('gm')));
    }

    public function testAPostWithoutOptionalValuesIsExportedWithout(): void
    {
        $site = Site::inMemory();
        $site->oneShot('T-1');
        $post = new LookingForGroupPrivacy($site->records)->export(DataSubject::fromString('gm'))['posts'] ?? null;

        self::assertIsArray($post);
        self::assertIsArray($post[0]);
        self::assertSame([null, null, null], [$post[0]['format'], $post[0]['template'], $post[0]['availability']]);
    }

    public function testAMemberWithoutRecordsHasNothingToExport(): void
    {
        self::assertSame([], new LookingForGroupPrivacy(Site::inMemory()->records)->export(DataSubject::fromString('nobody')));
    }

    public function testTheErasureRunsAgainWithTheSameReport(): void
    {
        $site = Site::onDoctrine();
        $site->campaign('C-1');
        $site->apply('C-1', 'R-1');
        $privacy = new LookingForGroupPrivacy($site->records, 'app_');
        $report = $privacy->erase(DataSubject::fromString('gm'));

        self::assertSame('tilttek_looking_for_group', $privacy->module()->value);
        self::assertEquals(ErasureReport::of('tilttek_looking_for_group', $report->effects), $report);
        self::assertSame(['app_details', 'app_application_message', 'app_ledger'], array_keys($report->effects));
        self::assertSame(['Deleted'], array_values(array_unique(array_column($report->effects, 'name'))));
        self::assertSame([], $privacy->export(DataSubject::fromString('gm')));
        self::assertNull($site->message('R-1'));
        self::assertEquals($report, $privacy->erase(DataSubject::fromString('gm')));
    }

    public function testASubjectNoMemberCanBeHasNothing(): void
    {
        $privacy = new LookingForGroupPrivacy(Site::inMemory()->records);
        $subject = DataSubject::fromString('zoé@example.org');

        self::assertSame([], $privacy->export($subject));
        self::assertCount(3, $privacy->erase($subject)->effects);
    }
}
