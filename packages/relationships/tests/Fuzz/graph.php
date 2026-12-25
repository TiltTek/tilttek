<?php

declare(strict_types=1);

/*
 * The fuzz target of the graphs, run by `phil-dev fuzz`. The first byte picks the depth, the secrets the reader knows and
 * the moment shown; each group of three bytes after it is a party (its secrets), a link (its ends, its direction, its
 * secret), a change of a link, other secrets for it, its end, or the end of a party. Any input gives a graph or the
 * library's own exception, never another error, and neither graph, around a party or of the campaign, shows what the
 * reader may not see: every party shown is visible, every link joins two parties of the graph, is visible with both its
 * ends and has the attitude of the moment, no party lies farther than the depth, and every link around a party is in the
 * graph of the campaign.
 */
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\RelationshipsExceptionInterface;
use Tilttek\Relationships\Graph;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;
use Tilttek\Relationships\Visibility;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $secrets = ['s0', 's1', 's2', 's3'];
    $head = ord($input[0]);
    $depth = 1 + $head % 3;
    $known = array_values(array_filter($secrets, static fn (string $secret, int $bit): bool => 0 !== ($head >> (2 + $bit) & 1), \ARRAY_FILTER_USE_BOTH));
    $snapshot = new KnowledgeSnapshot('campaign', false, array_fill_keys($known, null));
    $store = new InMemoryRelationshipStore();
    $relationships = new Relationships($store);
    $change = static fn (int $day): Change => new Change(new Attitude('day-'.$day, $day % 7 - 3), new DateTimeImmutable('2026-12-01 UTC')->add(new DateInterval('P'.$day.'D')), 'member-gm');
    $at = 0 === ($head >> 6 & 1) ? null : new DateTimeImmutable('2026-12-06 UTC');
    $parties = 0;
    $links = [];

    foreach (str_split(substr($input, 1), 3) as $index => $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));

        try {
            $link = [] === $links ? null : $links[$b % count($links)];

            if (0 === $a % 2 || 0 === $parties) {
                $hidden = array_values(array_filter($secrets, static fn (string $secret, int $bit): bool => 0 !== ($b >> $bit & 1), \ARRAY_FILTER_USE_BOTH));
                $relationships->addParty(Party::npc('p'.$parties, 'campaign', 'Party '.$parties, $hidden));
                ++$parties;
            } elseif ($c < 192 || null === $link) {
                $direction = 0 === $c % 2 ? Direction::OneWay : Direction::Mutual;
                $own = 0 === intdiv($c, 2) % 3 ? [$secrets[intdiv($c, 6) % 4]] : [];
                $relationships->link('r'.$index, 'p'.(intdiv($a, 2) % $parties), 'p'.($b % $parties), $direction, $change($c % 5), $own);
                $links[] = 'r'.$index;
            } elseif ($c < 224) {
                $relationships->change($link, $change($c % 32));
            } elseif ($c < 240) {
                $relationships->replaceSecrets($link, 0 === $c % 2 ? [] : [$secrets[$a % 4]], $relationships->relationship($link)->secrets);
            } elseif ($c < 248) {
                $relationships->unlink($link);
            } else {
                $relationships->removeParty('p'.(intdiv($a, 2) % $parties));
            }
        } catch (RelationshipsExceptionInterface) {
            continue;
        }
    }

    $visibility = new Visibility($snapshot);
    $check = static function (Graph $graph, int $limit) use ($relationships, $visibility, $at): void {
        if (count($graph->parties) > $limit) {
            throw new LogicException('The graph holds more parties than its limit.');
        }

        foreach ($graph->parties as $party) {
            if (!$visibility->sees($party)) {
                throw new LogicException('The graph shows a hidden party.');
            }
        }

        foreach ($graph->edges as $edge) {
            $relationship = $edge->relationship;

            if (!$graph->has($relationship->from) || !$graph->has($relationship->to)) {
                throw new LogicException('A link joins a party outside the graph.');
            }

            if (!$visibility->seesRelationship($relationship, $relationships->party($relationship->from), $relationships->party($relationship->to))) {
                throw new LogicException('The graph shows a hidden link.');
            }

            if ($edge->attitude !== ($at instanceof DateTimeImmutable ? $relationship->attitudeAt($at) : $relationship->attitude())) {
                throw new LogicException('A link shows with the attitude of another moment.');
            }
        }
    };

    $check($relationships->exploreCampaign($snapshot, $at, 5), 5);
    $campaign = $relationships->exploreCampaign($snapshot, $at);
    $check($campaign, 200);

    try {
        $graph = $relationships->explore('p0', $snapshot, $depth, $at, 20);
    } catch (RelationshipsExceptionInterface) {
        $root = $store->party('p0');

        if ($root instanceof Party && $visibility->sees($root)) {
            throw new LogicException('A visible root is refused.');
        }

        return;
    }

    $check($graph, 20);

    foreach ($graph->parties as $party) {
        if ($graph->distance($party->id) > $depth) {
            throw new LogicException('The graph shows a party farther than its depth.');
        }
    }

    foreach ($graph->edges as $edge) {
        if (!in_array($edge, $campaign->edges, false)) {
            throw new LogicException('A link around a party is missing from the graph of the campaign.');
        }
    }
});
$config->setMaxLen(600);
