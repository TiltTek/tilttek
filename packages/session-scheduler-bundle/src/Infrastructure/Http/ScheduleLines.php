<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;
use Tilttek\SessionSchedulerBundle\Application\Contract\MemberDirectory;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Checks;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Repeat;

/**
 * The series and the sessions as the screens show them, their names asked of the application once a page.
 *
 * @internal
 */
final readonly class ScheduleLines
{
    public function __construct(
        private CampaignDirectory $campaigns,
        private MemberDirectory $members,
        private ClockInterface $clock,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<SeriesSession> $sessions
     * @param list<SeriesSession> $beside   the other sessions their titles must differ from
     *
     * @return list<SessionLine>
     */
    public function sessions(array $sessions, string $viewer, array $beside = []): array
    {
        $campaigns = $this->campaignNames(array_map(static fn (SeriesSession $read): string => $read->series->campaign, $sessions));
        $names = $this->names(array_map(static fn (SeriesSession $read): string => $read->gameMaster(), $sessions), $viewer);
        $now = $this->clock->now();
        $lines = [];

        foreach ($sessions as $read) {
            $session = $read->session;
            $runs = $viewer === $read->series->gameMaster;
            $lines[] = new SessionLine(
                $session->id,
                $read->series->id,
                $campaigns[$read->series->campaign],
                $session->startsAt,
                $session->endsAt(),
                $session->status->value,
                $session->offCalendar,
                $session->isRescheduled(),
                SessionStatus::Planned === $session->status && $session->startsAt > $now,
                $names[$read->gameMaster()],
                null !== $session->gameMaster,
                $read->reply($viewer)?->value,
                $read->takesPart($viewer),
                $runs,
                ($runs || $viewer === $session->gameMaster) && SessionStatus::Planned === $session->status && $session->startsAt <= $now,
                $read->present(),
                \count($read->series->players),
                $read->series->quorum,
                TitlePrecision::among($read, [...$sessions, ...$beside]),
                $session->version,
            );
        }

        return $lines;
    }

    /**
     * @param list<SeriesSession> $beside the other sessions its title must differ from
     */
    public function session(SeriesSession $read, string $viewer, array $beside = []): SessionLine
    {
        return $this->sessions([$read], $viewer, $beside)[0];
    }

    /**
     * Who is at the table of a session. That an absence came late is between the member who announced it and the game
     * masters.
     *
     * @return list<AttendeeLine>
     */
    public function attendees(SeriesSession $read, string $viewer): array
    {
        $members = $read->members();
        $names = $this->names($members, $viewer);
        $masters = [$read->series->gameMaster, $read->gameMaster()];
        $lines = [];

        foreach ($members as $member) {
            $reply = $read->reply($member);
            $shown = Reply::AbsentLate === $reply && $viewer !== $member && !\in_array($viewer, $masters, true) ? Reply::Absent : $reply;
            $lines[] = new AttendeeLine($names[$member], $shown->value ?? 'none', $member === $read->gameMaster());
        }

        return $lines;
    }

    /**
     * @param list<Series> $series
     *
     * @return list<SeriesLine>
     */
    public function series(array $series, string $viewer): array
    {
        $campaigns = $this->campaignNames(array_map(static fn (Series $one): string => $one->campaign, $series));
        $names = $this->names(array_merge(...array_map(static fn (Series $one): array => [$one->gameMaster, ...$one->players], $series)), $viewer);
        $lines = [];

        foreach ($series as $one) {
            $until = $one->rule->until;
            $lines[] = new SeriesLine(
                $one->id,
                $campaigns[$one->campaign],
                $names[$one->gameMaster],
                array_map(static fn (string $player): string => $names[$player], $one->players),
                $one->start,
                Repeat::of($one->rule, $one->start)->value,
                // A day has no time zone: that of the series, so that it reads as the day it is.
                $until instanceof DateTimeImmutable && $one->rule->untilIsDate ? new DateTimeImmutable($until->format('Y-m-d'), $one->start->getTimezone()) : $until?->setTimezone($one->start->getTimezone()),
                $one->minutes,
                $one->quorum,
                $one->notice,
                $one->reminder,
                $viewer === $one->gameMaster,
            );
        }

        return $lines;
    }

    /**
     * The names of members for the choices of a form, in alphabetical order; those without a name keep a number, so that
     * two are told apart.
     *
     * @param list<string> $members
     *
     * @return array<string, string>
     */
    public function choices(array $members, string $viewer): array
    {
        $members = array_values(array_unique($members));
        $known = [] === $members ? [] : $this->filled($this->members->names($members));
        $names = [];
        $unnamed = 0;

        foreach ($members as $member) {
            $names[$member] = match (true) {
                $member === $viewer => $this->trans('member.you'),
                isset($known[$member]) => $known[$member],
                default => $this->trans('member.numbered', ['number' => ++$unnamed]),
            };
        }

        asort($names, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $names;
    }

    public function campaign(string $campaign): string
    {
        return $this->campaignNames([$campaign])[$campaign];
    }

    /**
     * @param list<string> $campaigns
     *
     * @return array<string, string> a name for each
     */
    private function campaignNames(array $campaigns): array
    {
        $campaigns = array_values(array_unique($campaigns));
        $known = [] === $campaigns ? [] : $this->filled($this->campaigns->names($campaigns));
        $names = [];

        foreach ($campaigns as $campaign) {
            $names[$campaign] = $known[$campaign] ?? $this->trans('campaign.unnamed');
        }

        return $names;
    }

    /**
     * @param list<string> $members
     *
     * @return array<string, string> a name for each
     */
    private function names(array $members, string $viewer): array
    {
        $members = array_values(array_unique($members));
        $known = [] === $members ? [] : $this->filled($this->members->names($members));
        $names = [];

        foreach ($members as $member) {
            $names[$member] = $member === $viewer ? $this->trans('member.you') : $known[$member] ?? $this->trans('member.unnamed');
        }

        return $names;
    }

    /**
     * The names without the blank ones, which would make a link without a text and an event without a title.
     *
     * @param array<string, string> $names
     *
     * @return array<string, string>
     */
    private function filled(array $names): array
    {
        return array_filter($names, static fn (string $name): bool => '' !== trim($name));
    }

    /**
     * @param array<string, int> $parameters
     */
    private function trans(string $key, array $parameters = []): string
    {
        return $this->translator->trans($key, $parameters, Checks::DOMAIN);
    }
}
