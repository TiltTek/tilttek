<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Middleware;

/**
 * SQLite in memory, through a middleware that locks a table or reports no row on demand.
 */
#[CoversClass(DbalBookShelf::class)]
final class DbalBookShelfTest extends DbalBookShelfTestCase
{
    public function testAnUpdateThatReportsNoRowStillReplacesTheBook(): void
    {
        $middleware = new Middleware();
        $shelf = new DbalBookShelf(Database::connection($middleware));
        $shelf->save(new Book('rulebook', 320));

        $middleware->unmatched('UPDATE '.ReadingTables::BOOKS);
        $shelf->save(new Book('rulebook', 400));

        self::assertSame(400, $shelf->get('rulebook')->pages);
    }

    public function testABookThatIsUpdatedIsNeverInsertedAgain(): void
    {
        $middleware = new Middleware();
        $shelf = new DbalBookShelf(Database::connection($middleware));
        $shelf->save(new Book('rulebook', 320));

        $middleware->lock('INSERT INTO '.ReadingTables::BOOKS);
        $shelf->save(new Book('rulebook', 400));

        self::assertSame(400, $shelf->get('rulebook')->pages);
    }

    #[Override]
    protected function connection(): Connection
    {
        return Database::connection();
    }
}
