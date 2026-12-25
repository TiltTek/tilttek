<?php

declare(strict_types=1);

/*
 * The fuzz target of an open campaign, run by `phil-dev fuzz`. The first byte sets how many outings a game master may
 * hold at once (none for 0); each group of three bytes after it proposes, joins, leaves, takes, hands over, moves,
 * cancels, corrects or reports an outing, waits for a seat, admits who waits, retires or hands over a character, or
 * changes the group of game masters. Any input gives results or the library's own exception, never another error, and
 * the campaign keeps its promises: a character is out on one open outing at most and only while active, a party stays
 * within its size, neither it nor its waiting list holds its game master nor a player twice, only an open outing has a
 * waiting list, no game master holds more outings than allowed nor any once they step back, the group keeps an active
 * game master, a correction moves nothing already counted, and the players read no secret nor notes.
 */
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\Exception\WestMarchesExceptionInterface;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Perspective;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Store\InMemoryWestMarchesStore;
use Tilttek\WestMarches\WestMarches;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $limit = ord($input[0]) % 4;
    $store = new InMemoryWestMarchesStore();
    $marches = new WestMarches($store, 0 === $limit ? null : $limit);
    $marches->addGameMaster('c', 'gm0');
    $marches->addGameMaster('c', 'gm1');
    $marches->addRegion(new Region('r0', 'c', 'First', 'Open.', 'Hidden.'));
    $marches->addRegion(new Region('r1', 'c', 'Second', 'Open.', 'Hidden.'));

    // The first character is played by gm0: a game master plays on the outings the others run.
    foreach (['gm0', 'p1', 'p2', 'p3'] as $index => $player) {
        $marches->addCharacter(new Character('ch'.$index, 'c', $player, 'Hero '.$index, gold: 10));
    }

    $outings = 0;
    $start = new DateTimeImmutable('2026-12-10 UTC');

    foreach (str_split(substr($input, 1), 3) as $index => $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $at = $start->modify('+'.($index * 60 + $c % 120 - 60).' minutes');
        $outing = 'o'.($b % max(1, $outings));
        $character = 'ch'.($c % 4);
        $gameMaster = 'gm'.($c % 2);

        try {
            $counted = [$store->characters('c'), $marches->rewards('c')];

            match ($a % 17) {
                0 => $marches->propose(new Outing('o'.$outings++, 'c', 'p'.($b % 4), 'Outing', $at, maxPlayers: 1 + $c % 4)),
                1 => $marches->signUp($outing, $character, $at),
                2 => $marches->withdraw($outing, $character),
                3 => $marches->take($outing, $gameMaster, $at),
                4 => $marches->handOver($outing, $gameMaster, 0 === $c % 2 ? null : $at),
                5 => $marches->reschedule($outing, $at),
                6 => $marches->cancel($outing, 0 === $c % 3 ? 'p'.($b % 4) : $gameMaster),
                7 => $marches->report(new OutingReport(
                    $outing,
                    $gameMaster,
                    $at,
                    "Report\r\nof the outing",
                    array_map(static fn (string $member): CharacterOutcome => new CharacterOutcome($member, $b % 21 - 10, $c % 2, 0 === $b % 7), $store->outing($outing)?->characters() ?: [$character]),
                    ['r'.($b % 2)],
                    'Notes',
                )),
                8 => $marches->retireCharacter($character),
                9 => $marches->transferCharacter($character, 'p'.($b % 4), $gameMaster),
                10 => $marches->joinWaitingList($outing, $character, $at),
                11 => $marches->leaveWaitingList($outing, $character),
                12 => $marches->admit($outing, $character, $gameMaster, $at),
                13 => $marches->addGameMaster('c', $gameMaster),
                14 => $marches->retireGameMaster('c', $gameMaster),
                15 => $marches->correctReport($outing, $gameMaster, 1 + $b % 3, "Corrected\r\nreport"),
                default => $marches->correctOuting($outing, $gameMaster, $store->outing($outing)->revision ?? 0, 'Corrected'),
            };
        } catch (WestMarchesExceptionInterface) {
            continue;
        }

        if ($a % 17 > 14 && $counted !== [$store->characters('c'), $marches->rewards('c')]) {
            throw new LogicException('A correction moved what is already counted.');
        }

        $out = [];
        $held = [];
        $active = array_column(array_filter($marches->gameMasters('c'), static fn (GameMaster $member): bool => $member->active), 'member');

        if ([] === $active) {
            throw new LogicException('The group lost its last game master.');
        }

        foreach ($store->outings('c') as $known) {
            if (count($known->party) > $known->maxPlayers || (null !== $known->gameMaster && in_array($known->gameMaster, $known->players(), true))) {
                throw new LogicException('A party outgrew its outing, or holds its game master.');
            }

            if ([] !== $known->waiting && !$known->status->isOpen()) {
                throw new LogicException('A closed outing still has a waiting list.');
            }

            if (in_array($known->gameMaster, $known->waitingPlayers(), true) || [] !== array_intersect($known->players(), $known->waitingPlayers())) {
                throw new LogicException('A game master or a player of the party waits for a seat.');
            }

            $marches->waitingList($known->id);

            if (OutingStatus::Scheduled === $known->status) {
                if (!in_array($known->gameMaster, $active, true)) {
                    throw new LogicException('A game master stepped back while holding an outing.');
                }

                $held[$known->gameMaster] = ($held[$known->gameMaster] ?? 0) + 1;
            }

            foreach ($known->status->isOpen() ? $known->characters() : [] as $member) {
                if (isset($out[$member]) || !$marches->character($member)->isActive()) {
                    throw new LogicException('A character is out on two outings, or out while not active.');
                }

                $out[$member] = true;
            }
        }

        if (0 !== $limit && [] !== $held && max($held) > $limit) {
            throw new LogicException('A game master holds more outings than allowed.');
        }
    }

    foreach ($marches->map('c', Perspective::Players) as $region) {
        if (!$region->isDiscovered() || null !== $region->secret) {
            throw new LogicException('The players see a region nobody found, or its secret.');
        }
    }

    foreach ($marches->reports('c', Perspective::Players) as $report) {
        if (str_contains($report->summary, "\r")) {
            throw new LogicException('A report keeps a carriage return.');
        }

        if ('' !== $report->notes) {
            throw new LogicException('The players read the notes of the game masters.');
        }
    }
});
$config->setMaxLen(600);
