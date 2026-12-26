<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelfBundle\Application\Attempts;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Application\WishOrder;
use Tilttek\GameShelfBundle\Infrastructure\Form\WishData;
use Tilttek\GameShelfBundle\Infrastructure\Form\WishType;

/**
 * The wishlist of the member who looks, by level, then in their own order.
 */
final readonly class WishesController
{
    public const string LIST = 'tilttek_game_shelf_wishes';

    public const string EDIT = 'tilttek_game_shelf_wish';

    public const string REMOVE = 'tilttek_game_shelf_wish_remove';

    public const string UP = 'tilttek_game_shelf_wish_up';

    public const string DOWN = 'tilttek_game_shelf_wish_down';

    public function __construct(
        private Screens $screens,
        private GameShelves $shelves,
        private WishOrder $order,
        private ShelfLines $lines,
        private OpenGames $games,
        private FormFactoryInterface $forms,
    ) {
    }

    public function list(Request $request): Response
    {
        $wishes = $this->shelf($this->screens->member())->wishlist();
        $paging = Paging::of($request, \count($wishes), CopiesController::LISTED);

        return $this->screens->render($request, 'wishes.html.twig', ['wishes' => $this->lines->wishes($wishes, $paging, true), 'paging' => $paging]);
    }

    /**
     * The wish of a game: a new one when the member does not wish it yet.
     */
    public function edit(Request $request, string $game): Response
    {
        $member = $this->screens->member();
        $wish = $this->shelf($member)->wish($game);

        if (!$wish instanceof Wish && !$this->games->find($game) instanceof Entry) {
            throw new NotFoundHttpException('No such game.');
        }

        $data = $wish instanceof Wish ? WishData::of($wish) : new WishData();
        $form = $this->forms->create(WishType::class, $data);
        $form->handleRequest($request);

        if ($this->screens->submit($form, fn (): mixed => Attempts::run(fn (): mixed => $this->shelves->wish($member, $data->wish($game))))) {
            return $this->screens->redirect(self::LIST, ['saved' => 1]);
        }

        return $this->screens->render($request, 'wish.html.twig', ['title' => $this->lines->titles([$game], true)[$game], 'wished' => $wish instanceof Wish], $form);
    }

    /**
     * Shows the wish before it goes, then removes it once its member confirmed.
     */
    public function remove(Request $request, string $game): Response
    {
        if (!$request->isMethod('POST')) {
            $wish = $this->shelf($this->screens->member())->wish($game) ?? throw new NotFoundHttpException('No such wish.');

            return $this->screens->render($request, 'wish_remove.html.twig', ['line' => $this->lines->wishes([$wish], Paging::of($request, 1, 1), true)[0]]);
        }

        return $this->act($request, fn (string $member): mixed => $this->shelves->unwish($member, $game));
    }

    public function up(Request $request, string $game): RedirectResponse
    {
        return $this->act($request, function (string $member) use ($game): void {
            $this->order->up($member, $game);
        });
    }

    public function down(Request $request, string $game): RedirectResponse
    {
        return $this->act($request, function (string $member) use ($game): void {
            $this->order->down($member, $game);
        });
    }

    /**
     * @param callable(string): mixed $change
     */
    private function act(Request $request, callable $change): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, static fn (): mixed => $change($member), self::LIST);
    }

    private function shelf(string $member): Shelf
    {
        return $this->screens->read(fn (): Shelf => $this->shelves->shelf($member));
    }
}
