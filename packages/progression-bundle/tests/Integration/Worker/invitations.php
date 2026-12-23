<?php

declare(strict_types=1);

/*
 * One process of the race on the limit of shared streaks: says it is ready, waits for the signal every process starts
 * at, then invites the same member as many times as it is told, each time from an inviter of its own; the insertion of
 * a shared streak is delayed, so that the processes read the member's shared streaks before any of them writes one.
 * Prints how many invitations passed and how many were refused, as JSON.
 *
 * php invitations.php <autoload> <SQLite file> <worker> <invitations> <limit> <signal file> [<lock directory>]
 */

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\DriverManager;
use Phil\Resource\ResourceReference;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\FlockStore;
use Tilttek\Progression\Exception\StreakRefused;
use Tilttek\Progression\Lock\InMemorySharedStreakLock;
use Tilttek\Progression\Lock\SymfonySharedStreakLock;
use Tilttek\Progression\Progression;
use Tilttek\Progression\Store\InMemoryExperienceStore;
use Tilttek\Progression\Store\InMemoryMilestoneStore;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Tracks;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Tests\Integration\SlowSharing;

$arguments = array_map(static fn (mixed $argument): string => is_string($argument) ? $argument : '', array_values((array) ($_SERVER['argv'] ?? [])));
[, $autoload, $database, $worker, $invitations, $limit, $signal] = $arguments + ['', '', '', '', '0', '0', ''];
$lockDirectory = $arguments[7] ?? '';

require $autoload;

$connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $database], new Configuration()->setMiddlewares([new SlowSharing(300_000)]));
// The writers of SQLite wait for one another rather than fail at once.
$connection->executeStatement('PRAGMA busy_timeout = 10000');
$store = new DbalStreakStore($connection);
$rules = StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]], 'UTC');
$lock = '' === $lockDirectory ? new InMemorySharedStreakLock() : new SymfonySharedStreakLock(new LockFactory(new FlockStore($lockDirectory)));
$progression = new Progression(Tracks::fromArray([], 'UTC'), new StreakKeeper($rules, $store), new InMemoryExperienceStore(), new InMemoryMilestoneStore(), $store, new NativeClock(), (int) $limit, $lock);
$popular = ResourceReference::of('member', 'popular');
$result = ['passed' => 0, 'refused' => 0];

touch($signal.'-'.$worker);
$deadline = microtime(true) + 60.0;

while (!file_exists($signal)) {
    if (microtime(true) > $deadline) {
        fwrite(\STDERR, 'The signal to start never came.');

        exit(1);
    }

    usleep(1_000);
}

for ($invitation = 0; $invitation < (int) $invitations; ++$invitation) {
    try {
        $progression->invite(sprintf('w%s-%d', $worker, $invitation), 'daily', ResourceReference::of('member', sprintf('w%s-%d', $worker, $invitation)), $popular);
        ++$result['passed'];
    } catch (StreakRefused) {
        ++$result['refused'];
    }
}

echo json_encode($result);
