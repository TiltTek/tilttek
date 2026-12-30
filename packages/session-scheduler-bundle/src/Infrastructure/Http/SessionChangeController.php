<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use DateInterval;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\SessionScheduler\DateProposal;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\PostponeType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\StartType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\SubstituteType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\ThroughType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\WallClock;

/**
 * What the game master of a series changes of a session: its start, that of the next ones, who runs it, or other dates put
 * to the members.
 */
final readonly class SessionChangeController
{
    public const string MOVE = 'tilttek_session_scheduler_move';

    public const string POSTPONE = 'tilttek_session_scheduler_postpone';

    public const string SUBSTITUTE = 'tilttek_session_scheduler_substitute';

    public const string PROPOSE = 'tilttek_session_scheduler_propose';

    /**
     * @param bool $proposes whether dates are put to the members
     */
    public function __construct(
        private Screens $screens,
        private ScheduleReader $reader,
        private ScheduleChanges $changes,
        private SessionScheduler $scheduler,
        private ScheduleLines $lines,
        private CampaignDirectory $campaigns,
        private FormFactoryInterface $forms,
        private bool $proposes,
    ) {
    }

    public function move(Request $request, string $session): Response
    {
        $read = $this->run($session);

        if (!$this->isOpen($read)) {
            return $this->over($session);
        }

        $zone = $read->series->start->getTimezone();
        $form = $this->showing($read, $this->forms->create(StartType::class, ['startsAt' => WallClock::shown($read->session->startsAt->setTimezone($zone))]));
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $read, $zone): void {
            $startsAt = WallClock::moment(SeriesPlanController::date($form, 'startsAt'), $zone);
            $this->changes->makeOn($read->session->id, $this->shown($form), static fn (SessionScheduler $scheduler): Session => $scheduler->reschedule($read->session->id, $startsAt, $read->series->gameMaster));
        })) {
            return $this->done($session);
        }

        return $this->page($request, 'move', $read, $form);
    }

    public function postpone(Request $request, string $session): Response
    {
        $read = $this->run($session);

        if (!$this->isOpen($read)) {
            return $this->over($session);
        }

        $form = $this->showing($read, $this->forms->create(PostponeType::class, ['days' => 7]));
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $read): void {
            $days = $this->number($form, 'days');
            $this->changes->makeOn($read->session->id, $this->shown($form), static fn (SessionScheduler $scheduler): array => $scheduler->postpone($read->session->id, $days, $read->series->gameMaster));
        })) {
            return $this->done($session);
        }

        return $this->page($request, 'postpone', $read, $form);
    }

    public function substitute(Request $request, string $session): Response
    {
        $read = $this->run($session);

        if (!$this->isOpen($read)) {
            return $this->over($session);
        }

        $given = $read->session->gameMaster;
        $members = array_values(array_diff([...$this->campaigns->members($read->series->campaign), ...(null === $given ? [] : [$given])], [$read->series->gameMaster, ...$read->series->players]));
        $form = $this->showing($read, $this->forms->create(SubstituteType::class, ['gameMaster' => $given], ['members' => $this->lines->choices($members, $read->series->gameMaster)]));
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $read): void {
            $chosen = $form->get('gameMaster')->getData();
            $this->changes->makeOn($read->session->id, $this->shown($form), static fn (SessionScheduler $scheduler): Session => $scheduler->substitute($read->session->id, \is_string($chosen) ? $chosen : null, $read->series->gameMaster));
        })) {
            return $this->done($session);
        }

        return $this->page($request, 'substitute', $read, $form);
    }

    /**
     * Other dates for a session. The proposal is made once, outside any transaction: the application
     * may open a poll or write to the members.
     */
    public function propose(Request $request, string $session): Response
    {
        $read = $this->run($session);

        if (!$this->proposes) {
            throw new NotFoundHttpException('No date is put to the members.');
        }

        // The date chosen comes back through a change of the start, which only a planned session takes.
        if (!$this->isOpen($read)) {
            return $this->over($session);
        }

        $zone = $read->series->start->getTimezone();
        $ahead = WallClock::shown($this->reader->now()->setTimezone($zone)->add(new DateInterval('P14D'))->setTime(0, 0));
        $form = $this->forms->create(ThroughType::class, ['through' => $ahead, 'count' => 7], ['counted' => true]);
        $form->handleRequest($request);

        if ($this->screens->submit($form, fn (): DateProposal => $this->scheduler->proposeReplacement(
            $read->session->id,
            SeriesPlanController::endOf(SeriesPlanController::date($form, 'through'), $zone),
            $read->series->gameMaster,
            $this->number($form, 'count'),
        ))) {
            return $this->done($session);
        }

        return $this->page($request, 'propose', $read, $form);
    }

    private function run(string $session): SeriesSession
    {
        $member = $this->screens->member();

        return $this->screens->found(fn (): SeriesSession => $this->reader->runSession($session, $member));
    }

    /**
     * The form, which sends back the version of the session its page shows.
     *
     * @template T
     *
     * @param FormInterface<T> $form
     *
     * @return FormInterface<T>
     */
    private function showing(SeriesSession $read, FormInterface $form): FormInterface
    {
        return $form->add('version', HiddenType::class, ['mapped' => false, 'data' => (string) $read->session->version]);
    }

    /**
     * The version sent back; none is 0, which no kept session has.
     *
     * @template T
     *
     * @param FormInterface<T> $form
     */
    private function shown(FormInterface $form): int
    {
        $version = $form->get('version')->getData();

        return \is_string($version) ? (int) $version : 0;
    }

    private function isOpen(SeriesSession $read): bool
    {
        return SessionStatus::Planned === $read->session->status && $read->session->startsAt > $this->reader->now();
    }

    private function over(string $session): RedirectResponse
    {
        return $this->screens->redirect(SessionsController::SHOW, ['session' => $session, 'refused' => 'over']);
    }

    private function done(string $session): RedirectResponse
    {
        return $this->screens->redirect(SessionsController::SHOW, ['session' => $session, 'saved' => 1]);
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $form
     *
     * @throws InvalidSchedule when the field holds none
     */
    private function number(FormInterface $form, string $field): int
    {
        $number = $form->get($field)->getData();

        return \is_int($number) ? $number : throw InvalidSchedule::because('The form has no number.');
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $form
     */
    private function page(Request $request, string $change, SeriesSession $read, FormInterface $form): Response
    {
        return $this->screens->render($request, 'change.html.twig', [
            'change' => $change,
            'about' => $this->lines->campaign($read->series->campaign),
            'at' => $read->series->start,
            'session' => $this->lines->session($read, $read->series->gameMaster),
            'back' => ['route' => SessionsController::SHOW, 'parameters' => ['session' => $read->session->id]],
        ], $form);
    }
}
