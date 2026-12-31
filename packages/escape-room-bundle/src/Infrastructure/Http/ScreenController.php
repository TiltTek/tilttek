<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\EscapeRoomBundle\Application\StoredGame;
use Tilttek\EscapeRoomBundle\Infrastructure\Mercure\ScreenSubscriptions;

/**
 * `GET /escape-room/screen/{game}`: the hint screen of a game — the countdown, the hint or the message the host shows,
 * the outcome and the celebration of an escape, and the team's choice to show its result —, `GET /escape-room/screen/{game}/state`: the same without the
 * layout, which the Stimulus controller reads again when the hub tells it the game moved, or at intervals without a
 * hub, and `GET /escape-room/screen/{game}/subscription`: the viewer's subscription to the hub renewed, as JSON, for
 * a viewer the application still lets watch the game or run it.
 */
final readonly class ScreenController
{
    public const string SCREEN = 'tilttek_escape_room_screen';

    public const string STATE = 'tilttek_escape_room_screen_state';

    public const string SUBSCRIPTION = 'tilttek_escape_room_screen_subscription';

    public function __construct(
        private Screens $screens,
        private Views $views,
        private ScreenSubscriptions $subscriptions,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function show(string $game): Response
    {
        try {
            $stored = $this->screens->game($game);
        } catch (NotFoundHttpException $notFoundHttpException) {
            return $this->withoutPuzzles($game, $notFoundHttpException);
        }

        $this->screens->assertWatches($stored);

        return $this->screens->render('@TilttekEscapeRoom/screen.html.twig', [
            'game' => $this->views->game($stored),
            'live' => $this->views->live($stored),
            'consent' => $this->screens->speaksForTeam($stored) ? $this->consent($stored) : null,
        ]);
    }

    public function state(string $game): Response
    {
        $stored = $this->screens->game($game);
        $this->screens->assertWatches($stored);

        return $this->screens->render('@TilttekEscapeRoom/_screen.html.twig', ['game' => $this->views->game($stored)]);
    }

    public function subscription(string $game): Response
    {
        $stored = $this->screens->game($game);
        $this->screens->assertFollows($stored);

        return Screens::private(new JsonResponse([
            'hub' => $this->subscriptions->subscribe($game),
            'renew_in' => $this->subscriptions->renewIn(),
        ]));
    }

    /**
     * Where the team of a game that no longer reads from the catalog takes its result off the leaderboard; anyone else
     * gets the answer of an unknown game.
     */
    private function withoutPuzzles(string $game, NotFoundHttpException $notFound): Response
    {
        $stored = $this->screens->gameWithoutPuzzles($game);

        if (!$this->screens->speaksForTeam($stored)) {
            throw $notFound;
        }

        return $this->screens->render('@TilttekEscapeRoom/unavailable.html.twig', ['consent' => $this->consent($stored)]);
    }

    /**
     * @return array{action: string, public: bool}
     */
    private function consent(StoredGame $game): array
    {
        return ['action' => $this->urls->generate(ConsentController::CONSENT, ['game' => $game->id]), 'public' => $game->game->public];
    }
}
