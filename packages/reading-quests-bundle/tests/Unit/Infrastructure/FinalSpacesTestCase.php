<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Closure;
use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheReadingsOfAReaderAreNeverThoseOfAnother(): void
    {
        $repository = new DbalReadingRepository($this->connection);
        $kept = $repository->save('member:ann', 'atlas', new StoredReading(1, Shelf::progressAt(1)));

        self::assertNull($repository->current('member:ann ', 'atlas'));
        self::assertNull($repository->current('member:ann', 'atlas '));
        self::assertSame([], [...$repository->readingsOf('member:ann ')]);
        $this->assertRefused(static fn (): StoredReading => $repository->save('member:ann ', 'atlas', new StoredReading(1, Shelf::progressAt(1))));

        foreach ([['member:ann ', 'atlas'], ['member:ann', 'atlas ']] as [$reader, $book]) {
            try {
                $repository->save($reader, $book, $kept);
                self::fail('The reading of another is not changed.');
            } catch (ReadingConflict) {
            }
        }

        $repository->eraseReader('member:ann ');

        self::assertEquals($kept, $repository->current('member:ann', 'atlas'));
        self::assertCount(1, [...$repository->readingsOf('member:ann')]);
        $repository->eraseReader('member:ann');
        self::assertNull($repository->current('member:ann', 'atlas'));
    }

    public function testTheGoalsOfAMemberAreNeverThoseOfAnother(): void
    {
        $repository = new DbalGoalRepository($this->connection);
        $goal = ReadingGoal::books(2026, 12);
        $repository->save('member:ann', $goal);
        $repository->save('member:ann', $goal);

        self::assertNull($repository->goal('member:ann ', 2026));
        self::assertSame([], $repository->goalsOf('member:ann '));
        $this->assertRefused(static fn () => $repository->save('member:ann ', ReadingGoal::books(2026, 1)));
        $repository->remove('member:ann ', 2026);
        $repository->eraseMember('member:ann ');

        self::assertEquals($goal, $repository->goal('member:ann', 2026));
        self::assertEquals([$goal], $repository->goalsOf('member:ann'));
        $repository->remove('member:ann', 2026);
        self::assertNull($repository->goal('member:ann', 2026));
        $repository->save('member:ann', $goal);
        $repository->eraseMember('member:ann');
        self::assertSame([], $repository->goalsOf('member:ann'));
    }

    public function testABookIsNotFoundUnderAnIdentifierThatEndsWithASpace(): void
    {
        $shelf = new DbalBookShelf($this->connection);
        $shelf->save(new Book('atlas', 320));

        self::assertFalse($shelf->has('atlas '));
        $shelf->remove('atlas ');
        self::assertTrue($shelf->has('atlas'));
        $shelf->remove('atlas');
        self::assertFalse($shelf->has('atlas'));

        $this->expectException(UnknownBook::class);
        $shelf->save(new Book('atlas', 320));
        $shelf->get('atlas ');
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            self::assertStringContainsString('final spaces', $invalidReadingQuest->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }
}
