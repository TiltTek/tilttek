<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Application\Attempts;
use Tilttek\GameShelfBundle\Application\NewId;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Infrastructure\Form\CopyData;
use Tilttek\GameShelfBundle\Infrastructure\Form\CopyType;

/**
 * The copies on the shelf of the member who looks.
 */
final readonly class CopiesController
{
    public const string LIST = 'tilttek_game_shelf_mine';

    public const string ADD = 'tilttek_game_shelf_copy_add';

    public const string EDIT = 'tilttek_game_shelf_copy_edit';

    public const string REMOVE = 'tilttek_game_shelf_copy_remove';

    public const string REMOVE_ALL = 'tilttek_game_shelf_mine_remove';

    public const int LISTED = 50;

    public function __construct(
        private Screens $screens,
        private GameShelves $shelves,
        private ShelfLines $lines,
        private OpenGames $games,
        private FormFactoryInterface $forms,
    ) {
    }

    /**
     * The copies in the order they were placed, or those of the status the address names.
     */
    public function list(Request $request): Response
    {
        $copies = $this->shelf($this->screens->member())->copies();
        $status = CopyStatus::tryFrom($request->query->getString('status'));
        $counts = [];

        foreach (CopyStatus::cases() as $case) {
            $counts[$case->value] = \count(array_filter($copies, static fn (Copy $copy): bool => $copy->has($case)));
        }

        $shown = $status instanceof CopyStatus ? array_values(array_filter($copies, static fn (Copy $copy): bool => $copy->has($status))) : $copies;
        $paging = Paging::of($request, \count($shown), self::LISTED);

        return $this->screens->render($request, 'copies.html.twig', [
            'copies' => $this->lines->copies($shown, $paging, true),
            'paging' => $paging,
            'status' => $status?->value,
            'counts' => $counts,
            'total' => \count($copies),
        ]);
    }

    /**
     * A new copy of the game of the address.
     */
    public function add(Request $request, string $game): Response
    {
        $member = $this->screens->member();
        $entry = $this->games->find($game) ?? throw new NotFoundHttpException('No such game.');
        $data = new CopyData();
        $data->key = NewId::key();

        return $this->form($request, $member, $data, null, $entry->id);
    }

    public function edit(Request $request, string $copy): Response
    {
        $member = $this->screens->member();
        $current = $this->shelf($member)->copy($copy) ?? throw new NotFoundHttpException('No such copy.');

        return $this->form($request, $member, CopyData::of($current), $current, $current->game);
    }

    /**
     * Shows the copy before it goes, then removes it once its member confirmed.
     */
    public function remove(Request $request, string $copy): Response
    {
        $member = $this->screens->member();

        if (!$request->isMethod('POST')) {
            $current = $this->shelf($member)->copy($copy) ?? throw new NotFoundHttpException('No such copy.');

            return $this->screens->render($request, 'copy_remove.html.twig', ['line' => $this->lines->copies([$current], Paging::of($request, 1, 1), true)[0]]);
        }

        return $this->screens->act($request, fn (): mixed => $this->shelves->remove($member, $copy), self::LIST);
    }

    /**
     * Says how many copies go, then removes them all once their member confirmed, unless the shelf changed since.
     */
    public function removeAll(Request $request): Response
    {
        $member = $this->screens->member();

        if (!$request->isMethod('POST')) {
            $shelf = $this->shelf($member);

            return [] === $shelf->copies()
                ? $this->screens->redirect(self::LIST)
                : $this->screens->render($request, 'copies_remove.html.twig', ['count' => \count($shelf->copies()), 'version' => $shelf->version]);
        }

        $version = $request->request->getInt('version');

        return $this->screens->act($request, fn (): mixed => $this->shelves->removeAll($member, $version), self::LIST);
    }

    private function form(Request $request, string $member, CopyData $data, ?Copy $current, string $game): Response
    {
        $form = $this->forms->create(CopyType::class, $data);
        $form->handleRequest($request);

        $id = $current->id ?? NewId::copy($data->key);

        if ($this->screens->submit($form, fn (): mixed => Attempts::run(fn (): mixed => $this->shelves->place($member, $data->copy($id, $game))))) {
            return $this->screens->redirect(self::LIST, ['saved' => 1]);
        }

        return $this->screens->render($request, 'copy.html.twig', ['title' => $this->lines->titles([$game], true)[$game], 'copy' => $current?->id], $form);
    }

    private function shelf(string $member): Shelf
    {
        return $this->screens->read(fn (): Shelf => $this->shelves->shelf($member));
    }
}
