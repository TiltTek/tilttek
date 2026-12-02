<?php

declare(strict_types=1);

/*
 * The fuzz target of a book read back from the database, run by `phil-dev fuzz`: any text in the facts column gives a
 * book checked as `Book` checks it, or the library's own exception, never another error.
 */

use Doctrine\DBAL\DriverManager;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;

require getenv('PHIL_DEV_AUTOLOAD');

$connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(array_values(ReadingTables::tables($connection->getDatabasePlatform(), true))) as $sql) {
    $connection->executeStatement($sql);
}

$shelf = new DbalBookShelf($connection);

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input) use ($connection, $shelf): void {
    $connection->executeStatement('DELETE FROM '.ReadingTables::BOOKS);
    $connection->insert(ReadingTables::BOOKS, ['id' => 'fuzzed', 'pages' => 10, 'facts' => $input]);

    try {
        $book = $shelf->get('fuzzed');
    } catch (InvalidReadingQuest) {
        return;
    }

    $shelf->save($book);

    $again = $shelf->get('fuzzed');

    if ($again->id !== $book->id || $again->pages !== $book->pages || $again->facts !== $book->facts) {
        throw new LogicException('A book saved again is not read back as it was.');
    }
});
$config->setMaxLen(2_000);
