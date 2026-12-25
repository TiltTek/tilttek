<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use InvalidArgumentException;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;

/**
 * The three tables of the bundle, under a prefix: `<prefix>details`, what each post says of the game, by its listing;
 * `<prefix>application_message`, what each applicant wrote, by their response; `<prefix>ledger`, who wrote each of them
 * and when. Lists and the weekly slots are kept in
 * JSON: no search reads them, phil/listings filters on the criteria of the listing.
 *
 * **Keys compare byte by byte.** On MySQL and MariaDB the keys are stored in `utf8mb4` with the `utf8mb4_bin`
 * collation, where a server's default would read `Table-7` as `table-7`. PostgreSQL's default collations are
 * deterministic and SQLite compares bytes: their columns keep the default.
 */
final class LookingForGroupTables
{
    public const string DEFAULT_PREFIX = 'tilttek_lfg_';

    public const string PREFIX_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/D';

    /** The longest IANA time zone name is 32 bytes; twice that leaves room for new ones. */
    public const int TIME_ZONE_LENGTH = 64;

    /** A key of tilttek/rpg-systems or of a template, a choice of phil/listings: 64 characters at most. */
    public const int KEY_LENGTH = 64;

    private const int ENUM_LENGTH = 16;

    private function __construct()
    {
    }

    /**
     * @return non-empty-literal-string
     */
    public static function details(string $prefix = self::DEFAULT_PREFIX): string
    {
        return self::checked($prefix).'details';
    }

    /**
     * @return non-empty-literal-string
     */
    public static function messages(string $prefix = self::DEFAULT_PREFIX): string
    {
        return self::checked($prefix).'application_message';
    }

    /**
     * @return non-empty-literal-string
     */
    public static function ledger(string $prefix = self::DEFAULT_PREFIX): string
    {
        return self::checked($prefix).'ledger';
    }

    /**
     * Adds the three tables to the schema, each when it is not there yet.
     */
    public static function configure(Schema $schema, string $prefix = self::DEFAULT_PREFIX, ?AbstractPlatform $platform = null): Schema
    {
        $binary = $platform instanceof AbstractMySQLPlatform;

        $schema = self::add($schema, self::details($prefix), ['listing'], [
            self::string('listing', ListingId::MAX_LENGTH, $binary),
            self::string('kind', self::ENUM_LENGTH),
            self::text('systems'),
            self::text('languages'),
            self::integer('seats'),
            self::boolean('beginners'),
            self::text('safety_tools'),
            self::string('time_zone', self::TIME_ZONE_LENGTH, nullable: true),
            self::text('slots', nullable: true),
            self::string('format', self::ENUM_LENGTH, nullable: true),
            self::string('template', self::KEY_LENGTH, nullable: true),
        ]);

        $schema = self::add($schema, self::messages($prefix), ['response'], [
            self::string('response', ResponseId::MAX_LENGTH, $binary),
            self::text('message'),
        ]);

        $ledger = self::ledger($prefix);

        return self::add($schema, $ledger, ['kind', 'id'], [
            self::string('kind', self::ENUM_LENGTH),
            self::string('id', max(ListingId::MAX_LENGTH, ResponseId::MAX_LENGTH), $binary),
            self::string('listing', ListingId::MAX_LENGTH, $binary),
            self::string('author', MemberId::MAX_LENGTH, $binary),
            self::instant('written_at'),
        ], [
            self::index($ledger.'_author', ['author', 'kind', 'id']),
            self::index($ledger.'_listing', ['listing', 'kind', 'id']),
            self::index($ledger.'_written', ['kind', 'written_at']),
        ]);
    }

    /**
     * @return literal-string
     */
    private static function checked(string $prefix): string
    {
        if (1 !== preg_match(self::PREFIX_PATTERN, $prefix)) {
            throw new InvalidArgumentException('A table prefix is a lowercase letter then up to 39 lowercase letters, digits or "_".');
        }

        /** @var non-falsy-string&literal-string $prefix the pattern admits lowercase letters, digits and "_" only */
        return $prefix;
    }

    /**
     * @param non-empty-string                 $name
     * @param non-empty-list<non-empty-string> $key
     * @param list<Column>                     $columns
     * @param list<Index>                      $indexes
     */
    private static function add(Schema $schema, string $name, array $key, array $columns, array $indexes = []): Schema
    {
        if ($schema->hasTable($name)) {
            return $schema;
        }

        return $schema->edit()->addTable(Table::editor()
            ->setUnquotedName($name)
            ->setColumns(...$columns)
            ->setPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames(...$key)->create())
            ->setIndexes(...$indexes)
            ->create())->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function string(string $name, int $length, bool $binary = false, bool $nullable = false): Column
    {
        $column = Column::editor()->setUnquotedName($name)->setTypeName(Types::STRING)->setLength($length)->setNotNull(!$nullable);

        if ($binary) {
            $column->setCharset('utf8mb4')->setCollation('utf8mb4_bin');
        }

        return $column->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function text(string $name, bool $nullable = false): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::TEXT)->setNotNull(!$nullable)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function integer(string $name): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::INTEGER)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function boolean(string $name): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::BOOLEAN)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function instant(string $name): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::DATETIME_IMMUTABLE)->create();
    }

    /**
     * @param non-empty-string                 $name
     * @param non-empty-list<non-empty-string> $columns
     */
    private static function index(string $name, array $columns): Index
    {
        return Index::editor()->setUnquotedName($name)->setUnquotedColumnNames(...$columns)->create();
    }
}
