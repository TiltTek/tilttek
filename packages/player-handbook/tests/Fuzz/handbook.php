<?php

declare(strict_types=1);

/*
 * The fuzz target of the player handbook, run by `phil-dev fuzz`. Each group of three bytes publishes an edition of
 * sections built from its bytes, or marks an edition read, or forgets a player, with a body that may be any bytes. Any
 * input gives results or the library's own exception, never another error, and the handbook keeps its promises: a
 * refused edition writes nothing, editions are numbered in turn, a player never reads a section not meant for them,
 * the last read never moves back, and the changes of a player name only sections they read in one of both editions.
 */
use Tilttek\PlayerHandbook\Audience;
use Tilttek\PlayerHandbook\ChangeKind;
use Tilttek\PlayerHandbook\Edition;
use Tilttek\PlayerHandbook\Exception\HandbookNotFound;
use Tilttek\PlayerHandbook\Exception\PlayerHandbookExceptionInterface;
use Tilttek\PlayerHandbook\PlayerHandbook;
use Tilttek\PlayerHandbook\Section;
use Tilttek\PlayerHandbook\SectionKind;
use Tilttek\PlayerHandbook\Store\InMemoryHandbookStore;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $store = new InMemoryHandbookStore();
    $handbook = new PlayerHandbook($store);
    $players = ['ana', 'bob', 'cy'];
    $audiences = [Audience::gameMaster(), Audience::everyone(), Audience::players(['ana']), Audience::players(['bob', 'cy'])];
    $kinds = SectionKind::cases();
    $at = new DateTimeImmutable('2026-12-11');
    $read = [];

    foreach (str_split($input, 3) as $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $player = $players[$b % 3];
        $latest = $store->latest('c');

        try {
            match ($a % 4) {
                0, 1 => $handbook->publish('c', array_map(
                    static fn (int $i): Section => new Section('s'.(($b + $i) % 5), $kinds[($a + $i) % 4], 'T'.($c % 2), 0 === $i ? $chunk : 'Body'.($b % 3), $audiences[($c + $i) % 4]),
                    range(0, $c % 3),
                ), 'gm', $at->modify(sprintf('%+d seconds', $b - 8))),
                2 => $handbook->markRead('c', $player, $c % 5),
                default => $handbook->forget('c', $player),
            };
        } catch (PlayerHandbookExceptionInterface) {
            if ($latest !== $store->latest('c')) {
                throw new LogicException('A refused change wrote an edition.');
            }

            continue;
        }

        $edition = $store->latest('c');

        if ($edition instanceof Edition && $edition->number !== ($latest->number ?? 0) + (0 === $a % 4 || 1 === $a % 4 ? 1 : 0)) {
            throw new LogicException('An edition skipped a number.');
        }

        if (2 === $a % 4 && ($store->lastRead('c', $player) ?? 0) < ($read[$player] ?? 0)) {
            throw new LogicException('The last read moved back.');
        }

        $read[$player] = 3 === $a % 4 ? 0 : max($read[$player] ?? 0, $store->lastRead('c', $player) ?? 0);

        if (!$edition instanceof Edition) {
            continue;
        }

        foreach ($players as $reader) {
            $view = $handbook->readFor('c', $reader);

            foreach ($view->sections as $section) {
                if (!$section->audience->includes($reader)) {
                    throw new LogicException('A player reads a section not meant for them.');
                }
            }

            foreach (['s0', 's1', 's2', 's3', 's4', 's5'] as $key) {
                try {
                    $linked = $handbook->sectionFor('c', $reader, $key);
                } catch (HandbookNotFound) {
                    $linked = null;
                }

                if ($linked !== $view->section($key)) {
                    throw new LogicException('A link shows a section the player does not read, or misses one they do.');
                }
            }

            $since = $store->lastRead('c', $reader);
            $before = null === $since ? null : $handbook->readFor('c', $reader, $since);

            foreach ($handbook->changesFor('c', $reader)->changes as $change) {
                $shown = ChangeKind::Removed === $change->kind ? $before?->section($change->key) : $view->section($change->key);

                if (!$shown instanceof Section) {
                    throw new LogicException('A change names a section the player did not read.');
                }
            }
        }
    }
});
