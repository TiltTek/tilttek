<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;

/**
 * The tables of the journal, added to the schema Doctrine generates so that the application's migrations create them:
 *
 * - `tilttek_journal_entry`: one row per entry, a sequence its primary key — the order the entries were first kept —,
 *   its identifier unique, the version compared in the `UPDATE` itself, indexed by journal and sequence, so that a
 *   journal's entries are read in order without a sort, and by author, for an export or an erasure;
 * - `tilttek_journal_block`: the blocks of each entry, the entry and the position their primary key, read in order
 *   without a sort; a text of up to 20 000 characters of UTF-8, which MySQL keeps in a `MEDIUMTEXT`.
 *
 * On MySQL and MariaDB, the identifiers compare byte by byte, as they do in PHP.
 */
final class JournalTables
{
    public const string ENTRIES = 'tilttek_journal_entry';

    public const string BLOCKS = 'tilttek_journal_block';

    /**
     * An identifier as the library takes it: an entry, a journal, an author, a subject, a block, a secret, a source.
     */
    public const int IDENTIFIER_LENGTH = 128;

    /**
     * A time as the store writes it, `2026-11-13T20:15:03.250000Z`: in UTC to the microsecond, sorted as text.
     */
    public const int TIME_LENGTH = 27;

    /**
     * The title of an entry, in characters.
     */
    public const int TITLE_LENGTH = 150;

    /**
     * The text of a block in bytes: 20 000 characters of up to four bytes each.
     */
    public const int TEXT_LENGTH = 80_000;

    /**
     * A value of the library's enumerations: a genre, an audience, a state, a kind, an origin.
     */
    public const int ENUM_LENGTH = 16;

    private function __construct()
    {
    }

    /**
     * The schema with the tables added, those it already has left as they are.
     */
    public static function configure(Schema $schema, AbstractPlatform $platform): Schema
    {
        $editor = $schema->edit();

        foreach (self::tables($platform) as $name => $table) {
            if (!$schema->hasTable($name)) {
                $editor->addTable($table);
            }
        }

        return $editor->create();
    }

    /**
     * @return array<string, Table>
     */
    public static function tables(AbstractPlatform $platform): array
    {
        $binary = $platform instanceof AbstractMySQLPlatform ? 'utf8mb4_bin' : null;

        return [
            self::ENTRIES => Table::editor()
                ->setUnquotedName(self::ENTRIES)
                ->addColumn(Column::editor()->setUnquotedName('seq')->setTypeName(Types::INTEGER)->setAutoincrement(true)->create())
                ->addColumn(self::string('id', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::string('journal', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::string('genre', self::ENUM_LENGTH, $binary))
                ->addColumn(self::string('author', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(self::string('title', self::TITLE_LENGTH, null))
                ->addColumn(self::string('audience', self::ENUM_LENGTH, $binary))
                ->addColumn(self::string('subject', self::IDENTIFIER_LENGTH, $binary, true))
                ->addColumn(self::string('state', self::ENUM_LENGTH, $binary))
                ->addColumn(self::string('published_at', self::TIME_LENGTH, $binary, true))
                ->addColumn(Column::editor()->setUnquotedName('version')->setTypeName(Types::INTEGER)->create())
                ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('seq')->create())
                ->addIndex(Index::editor()->setUnquotedName(self::ENTRIES.'_id')->setUnquotedColumnNames('id')->setType(IndexType::UNIQUE)->create())
                ->addIndex(self::index(self::ENTRIES.'_journal', 'journal', 'seq'))
                ->addIndex(self::index(self::ENTRIES.'_author', 'author', 'seq'))
                ->create(),
            self::BLOCKS => Table::editor()
                ->setUnquotedName(self::BLOCKS)
                ->addColumn(self::string('entry_id', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(Column::editor()->setUnquotedName('position')->setTypeName(Types::INTEGER)->create())
                ->addColumn(self::string('block_id', self::IDENTIFIER_LENGTH, $binary))
                ->addColumn(Column::editor()->setUnquotedName('body')->setTypeName(Types::TEXT)->setLength(self::TEXT_LENGTH)->create())
                ->addColumn(self::string('kind', self::ENUM_LENGTH, $binary))
                ->addColumn(self::string('audience', self::ENUM_LENGTH, $binary))
                ->addColumn(self::string('secret', self::IDENTIFIER_LENGTH, $binary, true))
                ->addColumn(self::string('origin', self::ENUM_LENGTH, $binary))
                ->addColumn(self::string('source', self::IDENTIFIER_LENGTH, $binary, true))
                ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entry_id', 'position')->create())
                ->create(),
        ];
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
     * @param non-empty-string ...$columns
     */
    private static function index(string $name, string ...$columns): Index
    {
        return Index::editor()->setUnquotedName($name)->setUnquotedColumnNames(...$columns)->create();
    }
}
