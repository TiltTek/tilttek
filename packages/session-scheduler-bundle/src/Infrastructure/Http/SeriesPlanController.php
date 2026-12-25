<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\SessionScheduler\DateProposal;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\DatesType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\StartType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\ThroughType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\WallClock;

/**
 * What a game master adds to a series: the sessions of its rule, one at another date, or dates put to the members.
 */
final readonly class SeriesPlanController
{
    public const string PLAN = 'tilttek_session_scheduler_plan';

    public const string ADD = 'tilttek_session_scheduler_add';

    public const string DATES = 'tilttek_session_scheduler_dates';

    /**
     * @param bool $proposes whether dates are put to the members
     */
    public function __construct(
        private Screens $screens,
        private ScheduleReader $reader,
        private ScheduleChanges $changes,
        private SessionScheduler $scheduler,
        private ScheduleLines $lines,
        private FormFactoryInterface $forms,
        private bool $proposes,
    ) {
    }

    public function plan(Request $request, string $series): Response
    {
        $read = $this->run($series);
        $form = $this->forms->create(ThroughType::class, ['through' => $this->day($read, 'P3M')]);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $read): void {
            $through = self::endOf(self::date($form, 'through'), $read->start->getTimezone());
            $this->changes->make(static fn (SessionScheduler $scheduler): array => $scheduler->plan($read->id, $through, $read->gameMaster));
        })) {
            return $this->screens->redirect(SeriesController::SHOW, ['series' => $series, 'saved' => 1]);
        }

        return $this->page($request, 'plan', $read, $form);
    }

    public function add(Request $request, string $series): Response
    {
        $read = $this->run($series);
        $form = $this->forms->create(StartType::class);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $read): void {
            $startsAt = WallClock::moment(self::date($form, 'startsAt'), $read->start->getTimezone());
            $this->changes->make(static fn (SessionScheduler $scheduler): Session => $scheduler->add($read->id, $startsAt, $read->gameMaster));
        })) {
            return $this->screens->redirect(SeriesController::SHOW, ['series' => $series, 'saved' => 1]);
        }

        return $this->page($request, 'add', $read, $form);
    }

    /**
     * The proposal is made once, outside any transaction: the application may open a poll or write to the members.
     */
    public function dates(Request $request, string $series): Response
    {
        $read = $this->run($series);

        if (!$this->proposes) {
            throw new NotFoundHttpException('No date is put to the members.');
        }

        $form = $this->forms->create(DatesType::class);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $read): DateProposal {
            $dates = [];

            foreach ($form as $field) {
                $typed = $field->getData();

                if ($typed instanceof DateTimeImmutable) {
                    $dates[] = WallClock::moment($typed, $read->start->getTimezone());
                }
            }

            return $this->scheduler->propose($read->id, $dates, $read->gameMaster);
        })) {
            return $this->screens->redirect(SeriesController::SHOW, ['series' => $series, 'saved' => 1]);
        }

        return $this->page($request, 'dates', $read, $form);
    }

    /**
     * The last second of a day in a time zone.
     */
    public static function endOf(DateTimeImmutable $day, DateTimeZone $zone): DateTimeImmutable
    {
        return new DateTimeImmutable($day->format('Y-m-d').' 23:59:59', $zone);
    }

    /**
     * A field that holds a date, once its form is valid.
     *
     * @template T
     *
     * @param FormInterface<T> $form
     */
    public static function date(FormInterface $form, string $field): DateTimeImmutable
    {
        $date = $form->get($field)->getData();

        return $date instanceof DateTimeImmutable ? $date : throw new NotFoundHttpException('The form has no such date.');
    }

    private function run(string $series): Series
    {
        $member = $this->screens->member();

        return $this->screens->found(fn (): Series => $this->reader->run($series, $member));
    }

    private function day(Series $series, string $ahead): DateTimeImmutable
    {
        return WallClock::shown($this->reader->now()->setTimezone($series->start->getTimezone())->add(new DateInterval($ahead))->setTime(0, 0));
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $form
     */
    private function page(Request $request, string $change, Series $series, FormInterface $form): Response
    {
        return $this->screens->render($request, 'change.html.twig', [
            'change' => $change,
            'about' => $this->lines->campaign($series->campaign),
            'at' => $series->start,
            'session' => null,
            'back' => ['route' => SeriesController::SHOW, 'parameters' => ['series' => $series->id]],
        ], $form);
    }
}
