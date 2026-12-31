<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\EscapeRoomBundle\Application\Exception\DeskRefused;
use Tilttek\EscapeRoomBundle\Application\GameDesk;

/**
 * `POST /escape-room/games/{game}/consent`: the team agrees, or no longer agrees, to show its result on the public
 * leaderboard — `public=1` or `public=0` —; the host may record it for the team. It changes at any time; a choice sent
 * while another move wrote the game is answered 409, to be sent again. A consent is withdrawn even when the room, a
 * puzzle or a hint of the game left the catalog.
 */
final readonly class ConsentController
{
    public const string CONSENT = 'tilttek_escape_room_consent';

    public function __construct(
        private Screens $screens,
        private GameDesk $desk,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(Request $request, string $game): Response
    {
        $public = $request->request->getBoolean('public');
        $this->screens->assertSpeaksForTeam($public ? $this->screens->game($game) : $this->screens->gameWithoutPuzzles($game));
        $this->screens->assertToken($request, Screens::CONSENT_TOKEN);

        try {
            $this->desk->consent($game, $public);
        } catch (DeskRefused $deskRefused) {
            throw new ConflictHttpException($deskRefused->getMessage(), $deskRefused);
        }

        if (Screens::wantsJson($request)) {
            return Screens::negotiated(new JsonResponse(['public' => $public]));
        }

        return Screens::negotiated(new RedirectResponse($this->urls->generate(ScreenController::SCREEN, ['game' => $game]), Response::HTTP_SEE_OTHER));
    }
}
