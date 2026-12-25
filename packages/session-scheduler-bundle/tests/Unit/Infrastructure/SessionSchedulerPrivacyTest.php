<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure;

use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\PlayerRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReminderRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReplyRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SeriesRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;
use Tilttek\SessionSchedulerBundle\Infrastructure\Privacy\SessionSchedulerPrivacy;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(SessionSchedulerPrivacy::class)]
final class SessionSchedulerPrivacyTest extends TestCase
{
    public function testAnExportNamesNobodyElse(): void
    {
        $site = Site::sqlite();
        $site->series('played', 'gm', ['ada', 'bob']);
        $site->series('run', 'ada', ['bob']);
        $site->series('given', 'gm', ['bob']);
        [$session] = $site->plan('played', 1);
        [$given] = $site->plan('given', 1);
        $site->scheduler->absent($session->id, 'ada');
        $site->scheduler->confirm($session->id, 'bob');
        $site->scheduler->substitute($given->id, 'ada', 'gm');
        $site->feeds->issue('ada');
        $export = $this->privacy($site)->export(DataSubject::fromString('ada'));
        $series = static fn (string $id, bool $runs): array => ['id' => $id, 'campaign' => 'campaign', 'first_session' => '2027-03-05T19:00:00-05:00', 'time_zone' => 'America/Toronto', 'recurrence' => 'FREQ=WEEKLY', 'run_by_them' => $runs];

        self::assertSame([
            'series' => [$series('run', true), $series('played', false)],
            'sessions' => [
                ['id' => $session->id, 'starts_at' => '2027-03-05T19:00:00-05:00', 'status' => 'planned', 'reply' => 'absent', 'run_in_place_of_the_game_master' => false],
                ['id' => $given->id, 'starts_at' => '2027-03-05T19:00:00-05:00', 'status' => 'planned', 'reply' => null, 'run_in_place_of_the_game_master' => true],
            ],
            'calendar_address_drawn_at' => '2027-03-01T17:00:00+00:00',
        ], $export);
        self::assertDoesNotMatchRegularExpression('/"(gm|bob)"/', json_encode($export, \JSON_THROW_ON_ERROR));
    }

    public function testMoreThanAPageIsExported(): void
    {
        $site = Site::sqlite();
        $site->connection->transactional(static function () use ($site): void {
            for ($number = 0; $number < 51; ++$number) {
                $site->series('s'.$number, 'gm', ['ada']);
            }

            foreach ($site->plan('s0', 51) as $session) {
                $site->store->save($session->withReply('ada', Reply::Coming));
            }
        });
        $export = $this->privacy($site)->export(DataSubject::fromString('ada'));

        self::assertIsArray($export['series'] ?? null);
        self::assertIsArray($export['sessions'] ?? null);
        self::assertSame([51, 51], [\count($export['series']), \count($export['sessions'])]);
    }

    public function testAnErasureRunTwiceGivesTheSameReport(): void
    {
        $site = Site::sqlite();
        $site->series();
        $site->feeds->issue('ada');
        $privacy = $this->privacy($site);
        $first = $privacy->erase(DataSubject::fromString('ada'));

        self::assertEquals($first, $privacy->erase(DataSubject::fromString('ada')));
        self::assertEquals(ErasureReport::of('tilttek_session_scheduler', [
            SeriesRecord::TABLE => ErasureEffect::Redacted,
            PlayerRecord::TABLE => ErasureEffect::Deleted,
            SessionRecord::TABLE => ErasureEffect::Redacted,
            ReplyRecord::TABLE => ErasureEffect::Deleted,
            ReminderRecord::TABLE => ErasureEffect::Deleted,
            FeedRecord::TABLE => ErasureEffect::Deleted,
        ]), $first);
        self::assertSame(['tilttek_session_scheduler', []], [$privacy->module()->value, $privacy->export(DataSubject::fromString('ada'))]);
        self::assertSame(['bob'], $site->scheduler->series('series')->players);
    }

    public function testASubjectThatIsNoMemberHasNothing(): void
    {
        $privacy = $this->privacy(Site::sqlite());

        self::assertSame([], $privacy->export(DataSubject::fromString('ada@example.org')));
        self::assertEquals($privacy->erase(DataSubject::fromString('ada')), $privacy->erase(DataSubject::fromString('ada@example.org')));
        self::assertSame([], $privacy->export(DataSubject::fromString('ada')));
    }

    private function privacy(Site $site): SessionSchedulerPrivacy
    {
        return new SessionSchedulerPrivacy($site->store, $site->feeds, $site->forgetter);
    }
}
