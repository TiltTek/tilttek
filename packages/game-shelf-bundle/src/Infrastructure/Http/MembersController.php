<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Viewer;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;

/**
 * The shelf of a member as the others see it, and the style sheet of every page.
 *
 * A shelf that does not exist, one its member keeps private and one the application refuses to open answer the same: a
 * member reads that there is nothing there, a visitor is sent to the login.
 */
final readonly class MembersController
{
    public const string CSS = 'tilttek_game_shelf_css';

    public const string SHELF = 'tilttek_game_shelf_member';

    public const string WISHLIST = 'tilttek_game_shelf_member_wishes';

    private const string STYLE = <<<'CSS'
        .tilttek-game-shelf__nav ul, .tilttek-game-shelf__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; list-style: none; padding: 0; }
        .tilttek-game-shelf__nav a, .tilttek-game-shelf__actions a { display: inline-block; min-block-size: 24px; }
        .tilttek-game-shelf__list { list-style: none; padding: 0; }
        .tilttek-game-shelf__list > li { margin-block: 1rem; overflow-wrap: anywhere; }
        .tilttek-game-shelf__comment { white-space: pre-line; }

        CSS;

    public function __construct(
        private Screens $screens,
        private ShelfAccess $access,
        private GameShelves $shelves,
        private ShelfLines $lines,
    ) {
    }

    public function css(): Response
    {
        $response = new Response(self::STYLE, Response::HTTP_OK, ['Content-Type' => 'text/css; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
        $response->setPublic();
        $response->setMaxAge(86_400);

        return $response;
    }

    public function shelf(Request $request, string $member): Response
    {
        $viewer = $this->access->member();
        $as = $this->as($viewer);
        $shelf = $this->open($viewer, $member);

        if (!$shelf->shelfVisibility->shows($as)) {
            return $shelf->wishlistVisibility->shows($as)
                ? $this->screens->redirect(self::WISHLIST, ['member' => $member])
                : $this->closed($viewer, $member);
        }

        $copies = $shelf->view($as)->copies;
        $paging = Paging::of($request, \count($copies), CopiesController::LISTED);

        return $this->show($request, $shelf, $as, $viewer, 'member.html.twig', ['copies' => $this->lines->copies($copies, $paging, false), 'paging' => $paging]);
    }

    public function wishlist(Request $request, string $member): Response
    {
        $viewer = $this->access->member();
        $as = $this->as($viewer);
        $shelf = $this->open($viewer, $member);

        if (!$shelf->wishlistVisibility->shows($as)) {
            return $this->closed($viewer, $member);
        }

        $wishes = $shelf->view($as)->wishes;
        $paging = Paging::of($request, \count($wishes), CopiesController::LISTED);

        return $this->show($request, $shelf, $as, $viewer, 'member_wishes.html.twig', ['wishes' => $this->lines->wishes($wishes, $paging, false), 'paging' => $paging]);
    }

    /**
     * The shelf, when the application lets the viewer open it; a member always opens their own, as the others see it.
     */
    private function open(?string $viewer, string $member): Shelf
    {
        if ($viewer !== $member && !$this->access->opens($viewer, $member)) {
            throw $this->refusal($viewer);
        }

        return $this->screens->read(fn (): Shelf => $this->shelves->shelf($member));
    }

    /**
     * What a part nobody else sees answers: its own member is told where to show it.
     */
    private function closed(?string $viewer, string $member): RedirectResponse
    {
        return $viewer === $member ? $this->screens->redirect(SharingController::SHARE) : throw $this->refusal($viewer);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function show(Request $request, Shelf $shelf, Viewer $as, ?string $viewer, string $template, array $context): Response
    {
        $response = $this->screens->render($request, $template, [
            ...$context,
            'member' => $shelf->member,
            'name' => $this->lines->name($viewer, $shelf->member),
            'own' => $viewer === $shelf->member,
            'has_shelf' => $shelf->shelfVisibility->shows($as),
            'has_wishlist' => $shelf->wishlistVisibility->shows($as),
        ]);
        // What a member shows to anyone is not given to the search engines.
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    private function as(?string $viewer): Viewer
    {
        return null === $viewer ? Viewer::Anyone : Viewer::Member;
    }

    private function refusal(?string $viewer): AccessDeniedException|NotFoundHttpException
    {
        return null === $viewer ? new AccessDeniedException('This page is for the members.') : new NotFoundHttpException('No such shelf.');
    }
}
