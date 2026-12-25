<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;
use Tilttek\SessionSchedulerBundle\Application\MemberForgetter;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\PlayerRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReminderRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReplyRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SeriesRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;

/**
 * The part of the schedule in an access or erasure request. The export holds the series the member runs or plays in, the
 * sessions they answered for or ran in place of another, and when their calendar address was drawn; it names nobody else.
 * The erasure is that of `MemberForgetter`.
 */
final readonly class SessionSchedulerPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_session_scheduler';

    private const int BATCH = 50;

    public function __construct(
        private ScheduleCatalog $catalog,
        private CalendarFeeds $feeds,
        private MemberForgetter $forgetter,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $member = $subject->value;
        $series = [];
        $sessions = [];

        for ($offset = 0; [] !== $page = $this->catalog->seriesOf($member, $offset, self::BATCH); $offset += self::BATCH) {
            foreach ($page as $one) {
                $series[$one->id] = [
                    'id' => $one->id,
                    'campaign' => $one->campaign,
                    'first_session' => $one->start->format(DateTimeInterface::ATOM),
                    'time_zone' => $one->start->getTimezone()->getName(),
                    'recurrence' => (string) $one->rule,
                    'run_by_them' => $member === $one->gameMaster,
                ];
            }
        }

        for ($offset = 0; [] !== $page = $this->catalog->sessionsNaming($member, $offset, self::BATCH); $offset += self::BATCH) {
            foreach ($page as $session) {
                $sessions[$session->id] = self::session($session, $member);
            }
        }

        $address = $this->feeds->givenAt($member)?->format(DateTimeInterface::ATOM);

        return array_filter(['series' => array_values($series), 'sessions' => array_values($sessions), 'calendar_address_drawn_at' => $address], static fn (mixed $part): bool => [] !== $part && null !== $part);
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        if (self::isMember($subject->value)) {
            $this->forgetter->forget($subject->value);
        }

        return ErasureReport::of(self::MODULE, [
            SeriesRecord::TABLE => ErasureEffect::Redacted,
            PlayerRecord::TABLE => ErasureEffect::Deleted,
            SessionRecord::TABLE => ErasureEffect::Redacted,
            ReplyRecord::TABLE => ErasureEffect::Deleted,
            ReminderRecord::TABLE => ErasureEffect::Deleted,
            FeedRecord::TABLE => ErasureEffect::Deleted,
        ]);
    }

    /**
     * Whether the subject has the shape of a member: the schedule keeps nothing under another.
     */
    private static function isMember(string $subject): bool
    {
        try {
            // It checks an identifier, of the same shape for all of them.
            SessionQuery::ofSeries($subject);
        } catch (InvalidSchedule) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private static function session(Session $session, string $member): array
    {
        return [
            'id' => $session->id,
            'starts_at' => $session->startsAt->format(DateTimeInterface::ATOM),
            'status' => $session->status->value,
            'reply' => $session->reply($member)?->value,
            'run_in_place_of_the_game_master' => $member === $session->gameMaster,
        ];
    }
}
