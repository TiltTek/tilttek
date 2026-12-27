<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Application\Attempts;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Infrastructure\Form\NoteData;
use Tilttek\GameShelfBundle\Infrastructure\Form\NoteType;

/**
 * The notes of the member who looks, which nobody else reads.
 */
final readonly class NotesController
{
    public const string LIST = 'tilttek_game_shelf_notes';

    public const string EDIT = 'tilttek_game_shelf_note';

    public const string REMOVE = 'tilttek_game_shelf_note_remove';

    public function __construct(
        private Screens $screens,
        private GameShelves $shelves,
        private ShelfLines $lines,
        private OpenGames $games,
        private FormFactoryInterface $forms,
    ) {
    }

    public function list(Request $request): Response
    {
        $notes = $this->shelf($this->screens->member())->notes();
        $paging = Paging::of($request, \count($notes), CopiesController::LISTED);

        return $this->screens->render($request, 'notes.html.twig', ['notes' => $this->lines->notes($notes, $paging), 'paging' => $paging]);
    }

    /**
     * The note of a game; one left empty is dropped.
     */
    public function edit(Request $request, string $game): Response
    {
        $member = $this->screens->member();
        $note = $this->shelf($member)->note($game);

        if (!$note instanceof Note && !$this->games->find($game) instanceof Entry) {
            throw new NotFoundHttpException('No such game.');
        }

        $data = $note instanceof Note ? NoteData::of($note) : new NoteData();
        $form = $this->forms->create(NoteType::class, $data);
        $form->handleRequest($request);

        if ($this->screens->submit($form, fn (): mixed => Attempts::run(fn (): mixed => $this->shelves->note($member, $data->note($game))))) {
            return $this->screens->redirect(self::LIST, ['saved' => 1]);
        }

        return $this->screens->render($request, 'note.html.twig', ['title' => $this->lines->titles([$game], true)[$game]], $form);
    }

    /**
     * Shows the note before it goes, then deletes it once its member confirmed.
     */
    public function remove(Request $request, string $game): Response
    {
        $member = $this->screens->member();

        if (!$request->isMethod('POST')) {
            $note = $this->shelf($member)->note($game) ?? throw new NotFoundHttpException('No such note.');

            return $this->screens->render($request, 'note_remove.html.twig', ['line' => $this->lines->notes([$note], Paging::of($request, 1, 1))[0]]);
        }

        return $this->screens->act($request, fn (): mixed => $this->shelves->note($member, new Note($game)), self::LIST);
    }

    private function shelf(string $member): Shelf
    {
        return $this->screens->read(fn (): Shelf => $this->shelves->shelf($member));
    }
}
