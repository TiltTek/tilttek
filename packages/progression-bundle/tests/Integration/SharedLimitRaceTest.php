<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Integration;

use Composer\Autoload\ClassLoader;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Process\Process;
use Tilttek\Progression\Lock\SymfonySharedStreakLock;
use Tilttek\Progression\Progression;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\Database;

/**
 * Processes invite the same member at the same instant, on SQLite in a file, each insertion held back long enough for
 * the others to read the member's shared streaks first. Without a lock the processes all pass the limit's check, and
 * the member ends with more shared streaks than it allows; under the Symfony lock of the members, on a directory they
 * share, they check one after the other, and the limit holds exactly.
 */
#[CoversClass(Progression::class)]
#[CoversClass(SymfonySharedStreakLock::class)]
#[CoversClass(DbalStreakStore::class)]
final class SharedLimitRaceTest extends TestCase
{
    /**
     * How long the processes have to boot, in seconds. They start together once they are all ready, however busy the
     * machine is.
     */
    private const float BOOT = 60.0;

    /**
     * @return iterable<string, array{bool, int, int, int}>
     */
    public static function races(): iterable
    {
        yield 'without the lock' => [false, 1, 4, 1];
        yield 'under the lock, a limit of 1' => [true, 1, 4, 1];
        yield 'under the lock, a limit of 5' => [true, 5, 6, 2];
    }

    #[DataProvider('races')]
    public function testTheLimitOfSharedStreaksHoldsOnlyUnderTheLock(bool $locked, int $limit, int $workers, int $invitations): void
    {
        $work = sys_get_temp_dir().'/progression-race-'.getmypid().'-'.hrtime(true);
        mkdir($work);

        try {
            $database = $work.'/progression.sqlite';
            $connection = Database::file($database);

            [$passed, $refused] = $this->race($database, $locked ? $work : '', $limit, $workers, $invitations);
            $shared = new DbalStreakStore($connection)->sharedWith(ResourceReference::of('member', 'popular'));
            $connection->close();

            self::assertSame($workers * $invitations, $passed + $refused);
            self::assertCount($passed, $shared);

            if ($locked) {
                self::assertSame($limit, $passed, 'Under the lock of the members, the limit holds exactly.');
            } else {
                self::assertGreaterThan($limit, $passed, 'Without a lock, processes that read before any writes all pass the check.');
            }
        } finally {
            $files = glob($work.'/*');

            foreach (false === $files ? [] : $files as $file) {
                unlink($file);
            }

            rmdir($work);
        }
    }

    /**
     * Runs the workers at once and gives how many invitations passed and how many were refused, all told.
     *
     * @return array{int, int}
     */
    private function race(string $database, string $locks, int $limit, int $workers, int $invitations): array
    {
        $autoload = \dirname((string) new ReflectionClass(ClassLoader::class)->getFileName(), 2).'/autoload.php';
        $signal = \dirname($database).'/start';
        $processes = [];

        for ($worker = 1; $worker <= $workers; ++$worker) {
            $process = new Process([\PHP_BINARY, __DIR__.'/Worker/invitations.php', $autoload, $database, (string) $worker, (string) $invitations, (string) $limit, $signal, $locks]);
            $process->start();
            $processes[] = $process;
        }

        $deadline = microtime(true) + self::BOOT;

        while (\count((array) glob($signal.'-*')) < $workers && microtime(true) < $deadline) {
            usleep(1_000);
        }

        touch($signal);
        [$passed, $refused] = [0, 0];

        foreach ($processes as $process) {
            self::assertSame(0, $process->wait(), $process->getErrorOutput().$process->getOutput());
            $result = json_decode($process->getOutput(), true, 2, \JSON_THROW_ON_ERROR);
            self::assertIsArray($result);
            self::assertIsInt($result['passed']);
            self::assertIsInt($result['refused']);
            $passed += $result['passed'];
            $refused += $result['refused'];
        }

        return [$passed, $refused];
    }
}
