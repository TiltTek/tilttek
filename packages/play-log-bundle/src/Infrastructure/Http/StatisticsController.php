<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\PlayLog\GameStatistics;
use Tilttek\PlayLog\PlayerStatistics;
use Tilttek\PlayLog\PlayStatistics;
use Tilttek\PlayLog\Statistics;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;

/**
 * What the plays add up to, computed for each reading and never kept: for the member themself, and for a group, to those
 * who play in it. Nobody reads those of another member.
 */
final readonly class StatisticsController
{
    public const string MEMBER = 'tilttek_play_log_statistics';

    public const string GROUP = 'tilttek_play_log_group_statistics';

    /** The games one page shows. */
    private const int LISTED = 50;

    public function __construct(
        private Screens $screens,
        private PlayStatistics $statistics,
        private PlayLines $lines,
        private PlayerAccess $access,
    ) {
    }

    public function member(Request $request): Response
    {
        $member = $this->screens->member();
        $period = Period::of($request);

        return $this->render($request, $member, $this->statistics->ofMember($member, $period->first, $period->end()), $period, self::MEMBER);
    }

    public function group(Request $request, string $group): Response
    {
        $member = $this->screens->member();
        $name = $this->access->groups($member)[$group] ?? throw new NotFoundHttpException('No such group.');
        $period = Period::of($request);

        return $this->render($request, $member, $this->statistics->ofGroup($group, $period->first, $period->end()), $period, self::GROUP, ['group' => $group], $name);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function render(Request $request, string $viewer, Statistics $statistics, Period $period, string $route, array $parameters = [], ?string $group = null): Response
    {
        $paging = Paging::of($request, \count($statistics->games), self::LISTED);
        $games = \array_slice($statistics->games, $paging->offset(), $paging->size);

        $names = $this->lines->known(array_map(static fn (PlayerStatistics $player): string => $player->member, $statistics->players), $viewer);

        return $this->screens->render($request, 'statistics.html.twig', [
            'route' => $route,
            'parameters' => $parameters,
            'group' => $group,
            'period' => $period,
            'paging' => $paging,
            'statistics' => $statistics,
            'games' => $games,
            'titles' => $this->lines->titles(array_map(static fn (GameStatistics $game): string => $game->game, $games)),
            'players' => array_values(array_filter($statistics->players, static fn (PlayerStatistics $player): bool => isset($names[$player->member]))),
            'names' => $names,
        ]);
    }
}
