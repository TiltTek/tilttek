<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Exception\MarchesConflict;
use Tilttek\WestMarches\Exception\NotAGameMaster;
use Tilttek\WestMarches\Exception\RegionNotFound;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Store\InMemoryWestMarchesStore;
use Tilttek\WestMarches\WestMarches;

/**
 * The campaign "c": two game masters, the characters "a", "b" and "d" of "pa", "pb" and "pd", two regions and the outing
 * "o1", proposed by "pa".
 */
abstract class MarchesTestCase extends TestCase
{
    protected InMemoryWestMarchesStore $store;

    protected WestMarches $marches;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryWestMarchesStore();
        $this->marches = new WestMarches($this->store);
        $this->marches->addGameMaster('c', 'gm1');
        $this->marches->addGameMaster('c', 'gm2');

        foreach (['a', 'b', 'd'] as $id) {
            $this->marches->addCharacter(new Character($id, 'c', 'p'.$id, 'Hero '.$id));
        }

        $this->marches->addRegion(new Region('north', 'c', 'The north', 'Pines.', 'A dragon sleeps.'));
        $this->marches->addRegion(new Region('south', 'c', 'The south', 'Sand.'));
        $this->marches->propose(new Outing('o1', 'c', 'pa', 'The barrow', $this->minutes(0)));
    }

    final protected function propose(string $id, int $minutes): Outing
    {
        return $this->marches->propose(new Outing($id, 'c', 'pa', 'Outing '.$id, $this->minutes($minutes)));
    }

    final protected function minutes(int $minutes): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-10 18:00 UTC')->modify('+'.$minutes.' minutes');
    }

    /**
     * @param Closure(): mixed $action
     */
    final protected function conflict(Closure $action, string $message): void
    {
        $this->throws($action, MarchesConflict::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    final protected function denied(Closure $action, string $message): void
    {
        $this->throws($action, NotAGameMaster::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    final protected function invalid(Closure $action, string $message): void
    {
        $this->throws($action, InvalidWestMarches::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    final protected function expectRegion(Closure $action): void
    {
        $this->throws($action, RegionNotFound::class, 'No region "ghost".');
    }

    /**
     * @param Closure(): mixed        $action
     * @param class-string<Throwable> $class
     */
    private function throws(Closure $action, string $class, string $message): void
    {
        try {
            $action();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable, $throwable->getMessage());
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected '.$class.': '.$message);
    }
}
