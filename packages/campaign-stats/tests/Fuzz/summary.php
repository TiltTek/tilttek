<?php

declare(strict_types=1);

/*
 * The fuzz target of the statistics, run by `phil-dev fuzz`: each group of four bytes is a session or a roll — the
 * first byte picks which and the day, the others its length, its players or its die. Any input gives a summary or the
 * library's own exception, never another error. Each session counts once, held or cancelled; no player comes to more
 * sessions than were held; a kind of die is shown, with all its rolls, only when three players or more rolled it and
 * none more than half of it; the attendance stays in its order.
 */
use Tilttek\CampaignStats\Attendance;
use Tilttek\CampaignStats\CampaignStatistics;
use Tilttek\CampaignStats\Exception\CampaignStatsExceptionInterface;
use Tilttek\CampaignStats\Roll;
use Tilttek\CampaignStats\Session;
use Tilttek\CampaignStats\Store\InMemoryCampaignSource;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $source = new InMemoryCampaignSource();
    $start = new DateTimeImmutable('2026-01-01 19:00 UTC');
    $sessions = [];
    /** @var array<int, array<string, int>> $rolls rolls of each player, by faces */
    $rolls = [];

    try {
        foreach (str_split($input, 4) as $chunk) {
            if (4 !== strlen($chunk)) {
                continue;
            }

            [$kind, $a, $b, $c] = array_map(ord(...), str_split($chunk));
            $on = $start->modify('+'.($kind >> 2).' days');

            switch ($kind & 3) {
                case 0:
                    $sessions['s-'.$a] = true;
                    $source->addSession('c', Session::cancelled('s-'.$a, $on));
                    break;
                case 1:
                    $present = array_values(array_unique(array_map(static fn (int $bit): string => 'p'.$bit, array_keys(array_filter(str_split(str_pad(decbin($c), 8, '0', \STR_PAD_LEFT)), static fn (string $set): bool => '1' === $set)))));
                    $source->addSession('c', Session::held('s-'.$a, $on, 0 === $b ? null : $b * 6, $present));
                    $sessions['s-'.$a] = true;
                    break;
                default:
                    $source->addRoll('c', $on, new Roll('p'.($a % 8), $b, $c));
                    $rolls[$b]['p'.($a % 8)] = ($rolls[$b]['p'.($a % 8)] ?? 0) + 1;
            }
        }
    } catch (CampaignStatsExceptionInterface) {
        return;
    }

    $summary = new CampaignStatistics($source)->summary('c');

    if ($summary->held + $summary->cancelled !== count($sessions)) {
        throw new LogicException('A session is counted twice or left out.');
    }

    $shown = [];
    foreach ($rolls as $faces => $players) {
        if (count($players) >= 3 && 2 * max($players) <= array_sum($players)) {
            $shown[$faces] = array_sum($players);
        }
    }

    ksort($shown);
    $tallies = [];
    foreach ($summary->dice->dice ?? [] as $tally) {
        $tallies[$tally->faces] = $tally->rolls;
    }

    if ($tallies !== $shown) {
        throw new LogicException("A die is shown that tells one player's luck, or one shared is left out.");
    }

    $previous = null;

    foreach ($summary->attendance as $attendance) {
        if ($attendance->attended < 1 || $attendance->attended > $summary->held || $attendance->held !== $summary->held) {
            throw new LogicException('A player came to more sessions than were held.');
        }

        if ($previous instanceof Attendance && [$previous->attended, $attendance->player] < [$attendance->attended, $previous->player]) {
            throw new LogicException('The attendance is out of order.');
        }

        $previous = $attendance;
    }

    if (null !== $summary->averageMinutes() && ($summary->averageMinutes() < 6 || $summary->averageMinutes() > 1_440)) {
        throw new LogicException('The average length is out of the bounds of a session.');
    }
});
$config->setMaxLen(1_200);
