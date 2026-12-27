<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Exception\PlayNotFound;
use Tilttek\PlayLog\Exception\PlayRefused;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\GameIndex;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;
use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;
use Tilttek\PlayLogBundle\Application\NewId;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Infrastructure\Form\Checks;
use Tilttek\PlayLogBundle\Infrastructure\Form\PlayData;
use Tilttek\PlayLogBundle\Infrastructure\Form\PlayType;

/**
 * The plays a member logs, corrects and deletes: the game first, then what happened.
 */
final readonly class WritingController
{
    public const string CHOOSE = 'tilttek_play_log_add';

    public const string CREATE = 'tilttek_play_log_create';

    public const string GAME = 'tilttek_play_log_game';

    public const string EDIT = 'tilttek_play_log_edit';

    public const string DELETE = 'tilttek_play_log_delete';

    /** The button of the form that adds lines to the players, and sends nothing else. */
    public const string MORE = 'more';

    private const int SEARCH = 200;

    private const int FOUND = 20;

    private const int RECENT = 10;

    public function __construct(
        private Screens $screens,
        private PlayLog $log,
        private PlayReader $reader,
        private PlayLines $lines,
        private Catalog $catalog,
        private GameIndex $games,
        private PlayerDirectory $directory,
        private PlayerAccess $access,
        private FormFactoryInterface $forms,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Which game was played: those the member logged last, or a search.
     */
    public function choose(Request $request): Response
    {
        return $this->games($request, $this->screens->member(), null);
    }

    /**
     * Another game for a play logged under the wrong one.
     */
    public function game(Request $request, string $play): Response
    {
        $member = $this->screens->member();
        $this->screens->found(fn (): Play => $this->reader->logged($play, $member));

        return $this->games($request, $member, $play);
    }

    public function create(Request $request, string $game): Response
    {
        $member = $this->screens->member();
        $entry = $this->entry($game);
        $context = ['game' => $entry->id, 'title' => $entry->details()->name];
        $form = $this->form($request, PlayData::by($member), $member, null);
        $id = NewId::play($form->getData()->key);

        if ($this->asksLines($request, $form)) {
            return $this->withLines($request, $form, $member, null, 'play_create.html.twig', $context);
        }

        if ($this->screens->submit($form, fn (): Play => $this->record($form->getData()->play($id, $entry->id, $member)))) {
            return $this->screens->redirect(PlaysController::SHOW, ['play' => $id, 'saved' => 1]);
        }

        return $this->screens->render($request, 'play_create.html.twig', $context, $form);
    }

    public function edit(Request $request, string $play): Response
    {
        $member = $this->screens->member();
        $kept = $this->screens->found(fn (): Play => $this->reader->logged($play, $member));
        $asked = $request->query->getString('game');
        $game = '' === $asked || $asked === $kept->game ? $kept->game : $this->entry($asked)->id;
        $context = ['play' => $kept, 'title' => $this->lines->titles([$game])[$game], 'changed' => $game !== $kept->game];
        $form = $this->form($request, PlayData::of($kept), $member, $kept);

        if ($this->asksLines($request, $form)) {
            return $this->withLines($request, $form, $member, $kept, 'play_edit.html.twig', $context);
        }

        if ($this->screens->submit($form, function () use ($form, $kept, $game, $member): Play {
            $data = $form->getData()->keeping($kept->playedAt);

            return $this->log->correct($data->play($kept->id, $game, $member, Screens::version($data->version)), $member);
        })) {
            return $this->screens->redirect(PlaysController::SHOW, ['play' => $kept->id, 'saved' => 1]);
        }

        return $this->screens->render($request, 'play_edit.html.twig', $context, $form);
    }

    public function delete(Request $request, string $play): RedirectResponse
    {
        $member = $this->screens->member();

        if ('1' !== $request->request->getString('confirm')) {
            return $this->screens->redirect(self::EDIT, ['play' => $play, 'refused' => 'unconfirmed']);
        }

        return $this->screens->act($request, function () use ($play, $member): void {
            $this->reader->logged($play, $member);
            $this->log->delete($play, $member);
        }, [PlaysController::RECORDED, []], [self::EDIT, ['play' => $play]]);
    }

    /**
     * Logs a new play; the same form sent twice gives the play it logged the first time. Sent again with other values, it
     * is refused: nothing would say that they were lost.
     */
    private function record(Play $play): Play
    {
        try {
            return $this->log->record($play);
        } catch (PlayConflict|PlayRefused $refusal) {
            try {
                $kept = $this->reader->logged($play->id, $play->recordedBy);
            } catch (PlayNotFound) {
                throw $refusal;
            }

            return $this->entered($play) === $this->entered($kept) ? $kept : throw PlayConflict::changed($play->id);
        }
    }

    /**
     * What the member entered of a play, without what the log decides: the confirmations, the refusals and the version.
     *
     * @return array<string, mixed>
     */
    private function entered(Play $play): array
    {
        return [
            'game' => $play->game,
            'result' => $play->result->value,
            'playedAt' => $play->playedAt?->getTimestamp(),
            'minutes' => $play->minutes,
            'group' => $play->group,
            'place' => $play->place,
            'seats' => array_map(static fn (Seat $seat): array => [$seat->member, $seat->score, $seat->winner], $play->seats),
        ];
    }

    private function games(Request $request, string $member, ?string $play): Response
    {
        $search = mb_substr(mb_trim(mb_scrub($request->query->getString('q'), 'UTF-8'), encoding: 'UTF-8'), 0, self::SEARCH, 'UTF-8');
        $recent = '' === $search ? array_values(array_filter($this->reader->recentGames($member, self::RECENT), $this->isOpen(...))) : [];

        return $this->screens->render($request, 'games.html.twig', [
            'search' => $search,
            'play' => $play,
            'games' => '' === $search ? $this->lines->titles($recent) : \array_slice($this->games->search($search, self::FOUND), 0, self::FOUND, true),
        ]);
    }

    /**
     * Whether a play may be logged for the game: the catalogue still has it and does not hide it.
     */
    private function isOpen(string $game): bool
    {
        try {
            return !$this->catalog->get($game)->hidden;
        } catch (EntryNotFound) {
            return false;
        }
    }

    /**
     * A game a play may be logged for.
     */
    private function entry(string $game): Entry
    {
        try {
            $entry = $this->catalog->get($game);
        } catch (EntryNotFound $entryNotFound) {
            throw new NotFoundHttpException('No such game.', $entryNotFound);
        }

        return $entry->hidden ? throw new NotFoundHttpException('No such game.') : $entry;
    }

    /**
     * @param FormInterface<PlayData> $form
     */
    private function asksLines(Request $request, FormInterface $form): bool
    {
        return $form->isSubmitted() && $request->request->has(self::MORE);
    }

    /**
     * The form again as it was typed, with more lines for the players: nothing is checked nor kept yet.
     *
     * @param FormInterface<PlayData> $form
     * @param array<string, mixed>    $context
     */
    private function withLines(Request $request, FormInterface $form, string $member, ?Play $kept, string $template, array $context): Response
    {
        $longer = $this->forms->create(PlayType::class, $form->getData()->withLines(PlayData::LINES), $this->options($member, $kept));

        return $this->screens->render($request, $template, $context, $longer, true);
    }

    /**
     * @return FormInterface<PlayData>
     */
    private function form(Request $request, PlayData $data, string $member, ?Play $kept): FormInterface
    {
        $form = $this->forms->create(PlayType::class, $data, $this->options($member, $kept));
        $form->handleRequest($request);

        return $form;
    }

    /**
     * The players and the groups the form offers. Those the play already has stay, even when the member may no longer
     * choose them; those who declined their seat are left out, since the library refuses them.
     *
     * @return array{players: array<string, string>, groups: array<string, string>}
     */
    private function options(string $member, ?Play $kept): array
    {
        $seated = [$member];

        foreach ($kept->seats ?? [] as $seat) {
            if (null !== $seat->member) {
                $seated[] = $seat->member;
            }
        }

        $players = array_diff_key($this->directory->companions($member), array_flip($kept->declined ?? [])) + $this->lines->names($seated, $member);
        asort($players, \SORT_NATURAL | \SORT_FLAG_CASE);
        $players = [$member => $this->translator->trans('seat.you', [], Checks::DOMAIN)] + $players;
        $groups = $this->access->groups($member);
        $group = $kept?->group;

        if (null !== $group && !isset($groups[$group])) {
            $groups[$group] = $this->translator->trans('play.other_group', [], Checks::DOMAIN);
        }

        return ['players' => $players, 'groups' => $groups];
    }
}
