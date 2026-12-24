<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Phil\ReadingProgress\Progress;

/**
 * The reading tables, added to the schema Doctrine generates so that the application's migrations create them:
 *
 * - `tilttek_reading_progress`: one row per reading, the reader, the book and the reading number its primary key, so
 *   that the latest reading of a book and every reading of a reader are read on the key; the progress in its stored
 *   form, the version compared in the `UPDATE` itself, and what the book counted when the reading started, `unit` and
 *   `total`, null for a reading not started or stored before the columns were added;
 * - `tilttek_reading_goal`: one row per reader and calendar year, the target and the unit, null for books finished;
 * - `tilttek_reading_book`: the books, when the shelf is kept in the database, their facts as JSON.
 *
 * On MySQL and MariaDB, the identifiers compare byte by byte, as they do in PHP.
 */
final class ReadingTables
{
    public const string READINGS = 'tilttek_reading_progress';

    public const string GOALS = 'tilttek_reading_goal';

    public const string BOOKS = 'tilttek_reading_book';

    /** A reader or a book, as the libraries take them. */
    public const int IDENTIFIER_LENGTH = 128;

    /** A unit of `ReadingUnit`. */
    public const int UNIT_LENGTH = 16;

    private function __construct()
    {
    }

    /**
     * The schema with the tables added, those it already has left as they are.
     */
    public static function configure(Schema $schema, AbstractPlatform $platform, bool $books): Schema
    {
        $editor = $schema->edit();

        foreach (self::tables($platform, $books) as $name => $table) {
            if (!$schema->hasTable($name)) {
                $editor->addTable($table);
            }
        }

        return $editor->create();
    }

    /**
     * @param bool $books whether the shelf is kept in the database, which adds the table of the books
     *
     * @return array<string, Table>
     */
    public static function tables(AbstractPlatform $platform, bool $books): array
    {
        $binary = $platform instanceof AbstractMySQLPlatform ? 'utf8mb4_bin' : null;
        $tables = [
            self::READINGS => Table::editor()
                ->setUnquotedName(self::READINGS)
                ->addColumn(self::string('reader', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::string('book', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::integer('reading'))
                ->addColumn(self::string('progress', Progress::MAX_STORED_LENGTH, $binary))
                ->addColumn(self::integer('version'))
                ->addColumn(self::string('unit', self::UNIT_LENGTH, $binary, true))
                ->addColumn(self::integer('total', true))
                ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('reader', 'book', 'reading')->create())
                ->create(),
            self::GOALS => Table::editor()
                ->setUnquotedName(self::GOALS)
                ->addColumn(self::string('member', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::integer('year'))
                ->addColumn(self::integer('target'))
                ->addColumn(self::string('unit', self::UNIT_LENGTH, $binary, true))
                ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('member', 'year')->create())
                ->create(),
        ];

        if ($books) {
            $tables[self::BOOKS] = Table::editor()
                ->setUnquotedName(self::BOOKS)
                ->addColumn(self::string('id', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::integer('pages', true))
                ->addColumn(Column::editor()->setUnquotedName('facts')->setTypeName(Types::TEXT)->create())
                ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('id')->create())
                ->create();
        }

        return $tables;
    }

    /**
     * @param non-empty-string      $name
     * @param non-empty-string|null $collation
     */
    private static function string(string $name, int $length, ?string $collation, bool $nullable = false): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::STRING)->setLength($length)->setCollation($collation)->setNotNull(!$nullable)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function integer(string $name, bool $nullable = false): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::INTEGER)->setNotNull(!$nullable)->create();
    }
}
