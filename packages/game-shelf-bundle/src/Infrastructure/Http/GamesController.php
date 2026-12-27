<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\GameShelfBundle\Application\Contract\GameIndex;

/**
 * A search of the catalogue, to place a copy, wish a game or keep a note of it.
 */
final readonly class GamesController
{
    public const string SEARCH = 'tilttek_game_shelf_games';

    private const int TEXT = 200;

    private const int FOUND = 20;

    public function __construct(
        private Screens $screens,
        private GameIndex $index,
    ) {
    }

    public function search(Request $request): Response
    {
        $this->screens->member();
        // A control character, such as the null one PostgreSQL refuses, never reaches the index of the application.
        $typed = (string) preg_replace('/\p{Cc}+/u', ' ', mb_scrub($request->query->getString('q'), 'UTF-8'));
        $text = mb_substr(mb_trim($typed, encoding: 'UTF-8'), 0, self::TEXT, 'UTF-8');

        return $this->screens->render($request, 'games.html.twig', [
            'search' => $text,
            'games' => '' === $text ? [] : \array_slice($this->index->search($text, self::FOUND), 0, self::FOUND, true),
        ]);
    }
}
