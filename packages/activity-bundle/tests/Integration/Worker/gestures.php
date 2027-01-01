<?php

declare(strict_types=1);

/*
 * One process of the race on a projection's checkpoint: says it is ready, waits for the signal every process starts at,
 * then records gestures one after the other, each caught up live by a projection that takes its time and writes down
 * the positions it applies.
 *
 * php gestures.php <autoload> <work directory> <worker> <gestures> [locked]
 */

use Doctrine\DBAL\DriverManager;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\FlockStore;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Projection\LiveProjections;
use Tilttek\Activity\Projection\NoProjectionLock;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalActivityLog;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalCheckpoints;
use Tilttek\ActivityBundle\Infrastructure\Lock\SymfonyProjectionLock;
use Tilttek\ActivityBundle\Tests\Integration\SlowProjection;

$arguments = array_map(static fn (mixed $argument): string => is_string($argument) ? $argument : '', array_values((array) ($_SERVER['argv'] ?? [])));
[, $autoload, $work, $worker, $gestures, $locked] = $arguments + ['', '', '', '', '0', ''];

require $autoload;

$connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $work.'/activity.sqlite']);
// The writers of SQLite wait for one another rather than fail at once.
$connection->executeStatement('PRAGMA busy_timeout = 30000');
$clock = new NativeClock();
$log = new DbalActivityLog($connection, $clock);
$lock = 'locked' === $locked ? new SymfonyProjectionLock(new LockFactory(new FlockStore($work))) : new NoProjectionLock();
$projector = new Projector($log, new DbalCheckpoints($connection, $clock), lock: $lock);
$journal = new Journal($log, $clock, observers: [new LiveProjections($projector, new Projections([new SlowProjection($work.'/applied')]))]);

touch($work.'/ready-'.$worker);
$deadline = microtime(true) + 60.0;

while (!file_exists($work.'/start')) {
    if (microtime(true) > $deadline) {
        fwrite(\STDERR, 'The signal to start never came.');

        exit(1);
    }

    usleep(1_000);
}

for ($gesture = 0; $gesture < (int) $gestures; ++$gesture) {
    $journal->record(Activity::of(sprintf('w%s-%d', $worker, $gesture), 'member:'.$worker, 'game.played', $clock->now()));
}
