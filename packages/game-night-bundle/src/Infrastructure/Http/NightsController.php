<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Application\NightReader;

/**
 * What a member reads: the nights to come, those they signed up for, those they run, and one of them.
 */
final readonly class NightsController
{
    public const string CSS = 'tilttek_game_night_css';

    public const string INDEX = 'tilttek_game_night_index';

    public const string MINE = 'tilttek_game_night_mine';

    public const string HOSTED = 'tilttek_game_night_hosted';

    public const string SHOW = 'tilttek_game_night_night';

    /** The nights one page of a list shows. */
    private const int LISTED = 20;

    private const string STYLE = <<<'CSS'
        .tilttek-game-night__nav ul, .tilttek-game-night__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; list-style: none; padding: 0; }
        .tilttek-game-night__nav a, .tilttek-game-night__actions a { display: inline-block; min-block-size: 24px; }
        .tilttek-game-night__list { list-style: none; padding: 0; }
        .tilttek-game-night__list > li { margin-block: 1rem; overflow-wrap: anywhere; }
        .tilttek-game-night__field { display: inline-flex; flex-wrap: wrap; align-items: center; gap: .25rem .5rem; max-inline-size: 100%; }
        .tilttek-game-night__field > :is(input, select) { min-block-size: 24px; max-inline-size: 100%; }
        .tilttek-game-night__field > [type="checkbox"] { min-inline-size: 24px; }

        CSS;

    public function __construct(
        private Screens $screens,
        private NightReader $reader,
        private NightLines $lines,
    ) {
    }

    public function css(): Response
    {
        $response = new Response(self::STYLE, Response::HTTP_OK, ['Content-Type' => 'text/css; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
        $response->setPublic();
        $response->setMaxAge(86_400);

        return $response;
    }

    public function index(Request $request): Response
    {
        return $this->list($request, 'index', $this->reader->upcoming(), $this->screens->member());
    }

    public function mine(Request $request): Response
    {
        $member = $this->screens->member();

        return $this->list($request, 'mine', NightQuery::signedUp($member), $member);
    }

    /**
     * The nights the member hosts, or every night for one who manages them.
     */
    public function hosted(Request $request): Response
    {
        $member = $this->screens->member();

        return $this->list($request, 'hosted', $this->reader->runBy($member), $member);
    }

    public function show(Request $request, string $night): Response
    {
        $member = $this->screens->member();
        $read = $this->screens->found(fn (): GameNight => $this->reader->night($night, $member));

        return $this->screens->render($request, 'night.html.twig', ['night' => $this->lines->page($read, $member)]);
    }

    private function list(Request $request, string $current, NightQuery $query, string $member): Response
    {
        $paging = Paging::of($request, max(0, $this->reader->count($query)), self::LISTED);

        return $this->screens->render($request, 'index.html.twig', [
            'current' => $current,
            'paging' => $paging,
            'nights' => 0 === $paging->count ? [] : $this->lines->of($this->screens->found(fn (): array => $this->reader->page($query, $paging->offset(), $paging->size)), $member),
        ]);
    }
}
