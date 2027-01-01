<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Integration;

use Composer\Autoload\ClassLoader;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Process\Process;
use Tilttek\Activity\Projection\Projector;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivityTables;
use Tilttek\ActivityBundle\Infrastructure\Lock\SymfonyProjectionLock;

/**
 * Processes record gestures at the same instant, on SQLite in a file, each catching up the same slow projection live.
 * Without a lock, they read the same checkpoint and apply the same entries; under the Symfony lock, on a directory they
 * share, each entry is applied once, those of the processes turned away included.
 */
#[CoversClass(Projector::class)]
#[CoversClass(SymfonyProjectionLock::class)]
final class ConcurrentCatchUpsTest extends TestCase
{
    private const int WORKERS = 4;

    private const int GESTURES = 5;

    /**
     * How long the processes have to boot, in seconds; they start together once they are all ready.
     */
    private const float BOOT = 60.0;

    /**
     * @return iterable<string, array{bool}>
     */
    public static function races(): iterable
    {
        yield 'without the lock' => [false];
        yield 'under the lock' => [true];
    }

    #[DataProvider('races')]
    public function testEachEntryIsAppliedOnceOnlyUnderTheLock(bool $locked): void
    {
        $work = sys_get_temp_dir().'/activity-race-'.getmypid().'-'.hrtime(true);
        mkdir($work);

        try {
            $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $work.'/activity.sqlite']);
            $connection->executeStatement('PRAGMA journal_mode = WAL');

            foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(ActivityTables::configure(Schema::editor()->create())->getTables()) as $sql) {
                $connection->executeStatement($sql);
            }

            $connection->close();
            $this->race($work, $locked);

            $applied = array_map(intval(...), explode("\n", trim((string) file_get_contents($work.'/applied'))));
            sort($applied);
            $entries = range(1, self::WORKERS * self::GESTURES);

            if ($locked) {
                self::assertSame($entries, $applied);
            } else {
                self::assertSame($entries, array_values(array_unique($applied)));
                self::assertGreaterThan(\count($entries), \count($applied), 'Without a lock, processes that read the same checkpoint apply the same entries.');
            }
        } finally {
            $files = glob($work.'/*');

            foreach (false === $files ? [] : $files as $file) {
                unlink($file);
            }

            rmdir($work);
        }
    }

    private function race(string $work, bool $locked): void
    {
        $autoload = \dirname((string) new ReflectionClass(ClassLoader::class)->getFileName(), 2).'/autoload.php';
        $processes = [];

        for ($worker = 1; $worker <= self::WORKERS; ++$worker) {
            $process = new Process([\PHP_BINARY, __DIR__.'/Worker/gestures.php', $autoload, $work, (string) $worker, (string) self::GESTURES, $locked ? 'locked' : '']);
            $process->start();
            $processes[] = $process;
        }

        $deadline = microtime(true) + self::BOOT;

        while (\count((array) glob($work.'/ready-*')) < self::WORKERS && microtime(true) < $deadline) {
            usleep(1_000);
        }

        touch($work.'/start');

        foreach ($processes as $process) {
            self::assertSame(0, $process->wait(), $process->getErrorOutput().$process->getOutput());
        }
    }
}
