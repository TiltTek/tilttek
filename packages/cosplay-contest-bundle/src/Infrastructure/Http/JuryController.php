<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Phil\ProposalReview\Criterion;
use Psr\Clock\ClockInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Jury;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Infrastructure\Form\ScoreType;

/**
 * The pages of the judges: the entries of their divisions, and the grid of one.
 */
final readonly class JuryController
{
    public const string INDEX = 'tilttek_cosplay_contest_jury';

    public const string SCORE = 'tilttek_cosplay_contest_score';

    public const string RECUSE = 'tilttek_cosplay_contest_recuse';

    public function __construct(
        private Screens $screens,
        private JuryRoom $jury,
        private People $people,
        private FormFactoryInterface $forms,
        private ClockInterface $clock,
    ) {
    }

    public function index(Request $request, string $contest): Response
    {
        $member = $this->screens->member();
        $show = $this->screens->show($contest);
        $divisions = array_values(array_filter($show->contest->divisions, static fn (Division $division): bool => $show->isJudge($division->id, $member)));

        if ([] === $divisions) {
            throw new NotFoundHttpException('No such jury.');
        }

        $may = [];

        foreach ($show->registrations->registered() as $entry) {
            $may[$entry->id] = JuryRoom::mayScore($show, $entry, $member);
        }

        return $this->screens->render($request, 'jury.html.twig', $show, ['divisions' => $divisions, 'may' => $may, 'judging' => $show->timetable->isJudging($this->clock->now())]);
    }

    public function score(Request $request, string $contest, string $entry): Response
    {
        $member = $this->screens->member();
        $show = $this->screens->show($contest);
        $kept = $this->judged($show, $entry, $member);
        $form = $this->forms->create(ScoreType::class, ($show->scores[$entry][$member] ?? null)?->scores, ['criteria' => Jury::criteria()]);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($form, $contest, $entry, $member): null {
            $this->jury->score($contest, $entry, $member, $this->given($form->getData()));

            return null;
        })) {
            return $this->screens->redirect(self::INDEX, ['contest' => $contest, 'saved' => 1]);
        }

        return $this->screens->render($request, 'score.html.twig', $show, [
            'entry' => $kept,
            'names' => $this->people->names($kept->contestants),
            'judging' => $show->timetable->isJudging($this->clock->now()),
            'scored' => isset($show->scores[$entry][$member]),
        ], $form);
    }

    public function recuse(Request $request, string $contest, string $entry): RedirectResponse
    {
        $member = $this->screens->member();
        $this->judged($this->screens->show($contest), $entry, $member);

        return $this->screens->act($request, function () use ($contest, $entry, $member): null {
            $this->jury->recuse($contest, $entry, $member);

            return null;
        }, self::INDEX, ['contest' => $contest]);
    }

    /**
     * An entry the judge may score; another one is not found.
     */
    private function judged(Show $show, string $entry, string $member): Entry
    {
        $kept = $this->screens->found(static fn (): Entry => $show->registrations->entry($entry));

        return Status::Registered === $show->registrations->statusOf($entry) && JuryRoom::mayScore($show, $kept, $member) ? $kept : throw new NotFoundHttpException('No such entry.');
    }

    /**
     * @return array<string, int>
     */
    private function given(mixed $data): array
    {
        $scores = [];

        foreach (array_map(static fn (Criterion $criterion): string => $criterion->id, Jury::criteria()) as $criterion) {
            $value = \is_array($data) ? $data[$criterion] ?? null : null;

            if (\is_int($value)) {
                $scores[$criterion] = $value;
            }
        }

        return $scores;
    }
}
