<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Tilttek\SessionScheduler\Exception\ScheduleRefused;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;
use Tilttek\SessionSchedulerBundle\Application\MemberForgetter;
use Tilttek\SessionSchedulerBundle\Application\NewId;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Repeat;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\SeriesData;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\SeriesType;

/**
 * The series of a member, and those a game master creates and changes.
 */
final readonly class SeriesController
{
    public const string INDEX = 'tilttek_session_scheduler_series';

    public const string SHOW = 'tilttek_session_scheduler_series_show';

    public const string CHOOSE = 'tilttek_session_scheduler_new';

    public const string CREATE = 'tilttek_session_scheduler_create';

    public const string EDIT = 'tilttek_session_scheduler_edit';

    private const int LISTED = 20;

    /** The sessions to come the page of a series shows. */
    private const int COMING = 50;

    private const int PAST = 10;

    /**
     * @param bool $proposes whether dates are put to the members
     */
    public function __construct(
        private Screens $screens,
        private ScheduleReader $reader,
        private ScheduleChanges $changes,
        private ScheduleLines $lines,
        private CampaignDirectory $campaigns,
        private FormFactoryInterface $forms,
        private bool $proposes,
    ) {
    }

    public function index(Request $request): Response
    {
        $member = $this->screens->member();
        $paging = Paging::of($request, max(0, $this->reader->countSeriesOf($member)), self::LISTED);

        return $this->screens->render($request, 'series.html.twig', [
            'paging' => $paging,
            'series' => $this->lines->series($this->reader->seriesOf($member, $paging->offset(), $paging->size), $member),
        ]);
    }

    public function show(Request $request, string $series): Response
    {
        $member = $this->screens->member();
        $read = $this->screens->found(fn (): Series => $this->reader->series($series, $member));
        // One more than the page shows tells whether there are others.
        $coming = $this->reader->comingIn($read, self::COMING + 1);
        $past = $this->reader->pastIn($read, self::PAST);

        return $this->screens->render($request, 'series_show.html.twig', [
            'series' => $this->lines->series([$read], $member)[0],
            'coming' => $this->lines->sessions(\array_slice($coming, 0, self::COMING), $member, $past),
            'more' => \count($coming) > self::COMING,
            'past' => $this->lines->sessions($past, $member, $coming),
            'proposes' => $this->proposes,
        ]);
    }

    /**
     * The campaigns to create a series for, or the form at once when there is one.
     */
    public function choose(Request $request): Response
    {
        $campaigns = $this->campaigns->runBy($this->screens->member());

        if (1 === \count($campaigns)) {
            return $this->screens->redirect(self::CREATE, ['campaign' => array_key_first($campaigns)]);
        }

        asort($campaigns, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $this->screens->render($request, 'choose.html.twig', ['campaigns' => $campaigns]);
    }

    public function create(Request $request, string $campaign): Response
    {
        $member = $this->screens->member();

        if (!isset($this->campaigns->runBy($member)[$campaign])) {
            throw new AccessDeniedException('The member may not schedule this campaign.');
        }

        $data = new SeriesData();
        $data->key = NewId::key();
        $data->timeZone = SeriesData::zone(date_default_timezone_get());

        $form = $this->forms->create(SeriesType::class, $data, ['members' => $this->lines->choices($this->without($this->campaigns->members($campaign), $member), $member)]);
        $form->handleRequest($request);

        $id = NewId::series($data->key);

        if ($this->screens->submit($form, fn (): Series => $this->keep($data->series($id, $campaign, $member, null)))) {
            return $this->screens->redirect(SeriesPlanController::PLAN, ['series' => $id, 'saved' => 1]);
        }

        return $this->screens->render($request, 'series_form.html.twig', ['series' => null, 'campaign' => $this->lines->campaign($campaign)], $form);
    }

    public function edit(Request $request, string $series): Response
    {
        $member = $this->screens->member();
        $before = $this->screens->found(fn (): Series => $this->reader->run($series, $member));
        $data = SeriesData::of($before);
        // Those who left the campaign stay in the list for as long as they are in the series.
        $people = $this->lines->choices([$member, ...$before->players, ...$this->campaigns->members($before->campaign)], $member);
        $form = $this->forms->create(SeriesType::class, $data, [
            'members' => $people,
            'masters' => $people,
            'kept' => Repeat::Kept === $data->repeat,
        ]);
        $form->handleRequest($request);

        if ($this->screens->submit($form, fn (): Series => $this->changes->make(static fn (SessionScheduler $scheduler): Series => $scheduler->changeSeries($data->series($series, $before->campaign, $member, $before), $member)))) {
            // A game master who handed the series over may no longer read it.
            return $data->gameMaster === $member || \in_array($member, $data->players, true)
                ? $this->screens->redirect(self::SHOW, ['series' => $series, 'saved' => 1])
                : $this->screens->redirect(self::INDEX, ['saved' => 1]);
        }

        return $this->screens->render($request, 'series_form.html.twig', ['series' => $series, 'campaign' => $this->lines->campaign($before->campaign)], $form);
    }

    /**
     * Creates the series; the same form sent twice gives the series it created the first time. Sent again with other
     * values, it is refused: nothing would say that they were lost.
     */
    private function keep(Series $series): Series
    {
        try {
            return $this->changes->make(static fn (SessionScheduler $scheduler): Series => $scheduler->createSeries($series));
        } catch (ScheduleRefused $scheduleRefused) {
            $kept = $this->reader->run($series->id, $series->gameMaster);

            return $this->values($kept) === $this->values($series) ? $kept : throw $scheduleRefused;
        }
    }

    /**
     * What a form says of a series.
     *
     * @return list<int|list<string>|string|null>
     */
    private function values(Series $series): array
    {
        return [$series->campaign, $series->start->format(\DATE_ATOM), $series->start->getTimezone()->getName(), (string) $series->rule, $series->players, $series->minutes, $series->quorum, $series->notice, $series->reminder];
    }

    /**
     * @param list<string> $members
     *
     * @return list<string>
     */
    private function without(array $members, string $member): array
    {
        return array_values(array_filter($members, static fn (string $one): bool => $one !== $member && MemberForgetter::NOBODY !== $one));
    }
}
