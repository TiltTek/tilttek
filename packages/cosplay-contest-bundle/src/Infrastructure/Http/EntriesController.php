<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Psr\Clock\ClockInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;
use Tilttek\CosplayContestBundle\Application\Contract\MusicLibrary;
use Tilttek\CosplayContestBundle\Application\NewId;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Infrastructure\Form\EntryData;
use Tilttek\CosplayContestBundle\Infrastructure\Form\EntryType;

/**
 * The entries of the members: registered, corrected, left by one of the group, withdrawn.
 */
final readonly class EntriesController
{
    public const string ENTER = 'tilttek_cosplay_contest_enter';

    public const string EDIT = 'tilttek_cosplay_contest_entry';

    public const string WITHDRAW = 'tilttek_cosplay_contest_withdraw';

    public const string LEAVE = 'tilttek_cosplay_contest_leave';

    public function __construct(
        private Screens $screens,
        private Registry $registry,
        private People $people,
        private ContestantDirectory $directory,
        private FormFactoryInterface $forms,
        private ClockInterface $clock,
        private ?MusicLibrary $music = null,
    ) {
    }

    public function enter(Request $request, string $contest): Response
    {
        $member = $this->screens->member();
        $show = $this->screens->show($contest);
        $isOpen = $show->contest->isOpenAt($this->clock->now());
        $data = EntryData::blank();
        $form = $this->forms->create(EntryType::class, $data, $this->options($show, $member, null));
        $form->handleRequest($request);

        $id = NewId::of('e', $data->key);

        if ($this->screens->submit($form, fn (): mixed => $this->registry->register($contest, $data->entry($id, $member), $member, $data->file))) {
            return $this->screens->redirect(ContestsController::SHOW, ['contest' => $contest, 'saved' => 1]);
        }

        return $this->screens->render($request, 'entry_create.html.twig', $show, ['open' => $isOpen], $form);
    }

    public function edit(Request $request, string $contest, string $entry): Response
    {
        $member = $this->screens->member();
        $show = $this->screens->show($contest);
        $kept = $this->screens->found(static fn (): Entry => $show->registrations->entry($entry));
        $organizes = $this->screens->organizes($contest);

        if (!$organizes && !$show->isRegistrant($entry, $member)) {
            throw new NotFoundHttpException('No such entry.');
        }

        $isUnconfirmed = $show->isUnconfirmed($entry);
        $data = EntryData::of($kept, $isUnconfirmed, $organizes);
        $form = $this->forms->create(EntryType::class, $data, ['keeps_minor' => $kept->minor && !$organizes, 'confirms' => $organizes, 'unconfirmed' => $isUnconfirmed] + $this->options($show, $show->registrants[$entry], $kept));
        $form->handleRequest($request);

        if ($this->screens->submit($form, fn (): mixed => $this->done(fn () => $this->registry->correct($contest, $data->entry($entry, null), $organizes, $data->file, $data->withoutMusic, $data->seen ?? '')))) {
            return $this->screens->redirect(self::EDIT, ['contest' => $contest, 'entry' => $entry, 'saved' => 1]);
        }

        return $this->screens->render($request, 'entry_edit.html.twig', $show, [
            'entry' => $kept,
            'open' => $organizes || $show->contest->isOpenAt($this->clock->now()),
            'music' => $organizes && null !== $kept->music ? $this->music?->url($kept->music) : null,
        ], $form);
    }

    public function withdraw(Request $request, string $contest, string $entry): RedirectResponse
    {
        $member = $this->screens->member();
        $show = $this->screens->show($contest);
        $organizes = $this->screens->organizes($contest);

        if (!$organizes && !$show->isRegistrant($entry, $member)) {
            throw new NotFoundHttpException('No such entry.');
        }

        $isConfirmed = '1' === $request->request->getString('confirm');

        return $this->screens->act($request, fn (): mixed => $this->done(fn () => $this->registry->withdraw($contest, $entry)), $isConfirmed ? ContestsController::SHOW : self::EDIT, $isConfirmed ? ['contest' => $contest] : ['contest' => $contest, 'entry' => $entry], $isConfirmed);
    }

    /**
     * A contestant leaves a group somebody registered them in.
     */
    public function leave(Request $request, string $contest, string $entry): RedirectResponse
    {
        $member = $this->screens->member();
        $show = $this->screens->show($contest);
        $kept = $this->screens->found(static fn (): Entry => $show->registrations->entry($entry));

        if (!$kept->hasContestant($member)) {
            throw new NotFoundHttpException('No such entry.');
        }

        return $this->screens->act($request, fn (): mixed => $this->done(fn () => $this->registry->leave($contest, $entry, $member)), ContestsController::SHOW, ['contest' => $contest]);
    }

    /**
     * @param callable(): void $change
     */
    private function done(callable $change): null
    {
        $change();

        return null;
    }

    /**
     * The members the form offers: those of the entry stay, even when nobody may choose them any more.
     *
     * @return array{people: array<array-key, string>, divisions: array<string, string>, is_new: bool, has_music: bool, takes_music: bool}
     */
    private function options(Show $show, string $registrant, ?Entry $kept): array
    {
        $people = $this->directory->companions($registrant) + $this->people->names($kept->contestants ?? []);
        unset($people[$kept instanceof Entry ? '' : $registrant]);
        asort($people, \SORT_NATURAL | \SORT_FLAG_CASE);
        $divisions = [];

        foreach ($show->contest->divisions as $division) {
            $divisions[$division->id] = $division->label;
        }

        return ['people' => $people, 'divisions' => $divisions, 'is_new' => !$kept instanceof Entry, 'has_music' => null !== $kept?->music, 'takes_music' => $this->music instanceof MusicLibrary];
    }
}
