<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Doctrine;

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
 * The four tables of the safety tools, added to the schema Doctrine generates so that the application's migrations
 * create them:
 *
 * - `tilttek_table_safety_table`: each table's settings, as JSON;
 * - `tilttek_table_safety_participation`: each participant's lines and veils, checklist and session zero at each
 *   table, as JSON, one row per table and participant, with its place in the agreement and in the pact, null in one it
 *   does not answer;
 * - `tilttek_table_safety_signal`: the signals raised during play — the author's reference only on a named signal —,
 *   ordered by the microsecond they were raised at, an answer with the check-in it answers, `check_in`;
 * - `tilttek_table_safety_feedback`: the stars and wishes of each session, one row per table, session and participant,
 *   with the moment of the first ones, `first_given_at`, and their place in the session.
 *
 * On MySQL and MariaDB, the identifiers and the codes take the `utf8mb4_bin` collation, so that two members whose
 * identifiers differ by case or accent stay two.
 */
final class TableSafetyTables
{
    public const string TABLES = 'tilttek_table_safety_table';

    public const string PARTICIPATIONS = 'tilttek_table_safety_participation';

    public const string SIGNALS = 'tilttek_table_safety_signal';

    public const string FEEDBACK = 'tilttek_table_safety_feedback';

    /**
     * A resource reference: a kind of 64 bytes, a colon and an identifier of 255.
     */
    public const int REFERENCE_LENGTH = 320;

    private function __construct()
    {
    }

    /**
     * The schema with the four tables added, those it already has left as they are.
     * Without a platform, the columns keep the connection's default collation: the schema listener always gives the
     * platform of its connection.
     */
    public static function configure(Schema $schema, ?AbstractPlatform $platform = null): Schema
    {
        $editor = $schema->edit();
        $collation = $platform instanceof AbstractMySQLPlatform ? 'utf8mb4_bin' : null;

        if (!$schema->hasTable(self::TABLES)) {
            $editor->addTable(Table::editor()
                ->setUnquotedName(self::TABLES)
                ->addColumn(self::string('table_ref', self::REFERENCE_LENGTH, $collation))
                ->addColumn(self::text('settings'))
                ->addPrimaryKeyConstraint(self::primary('table_ref'))
                ->create());
        }

        if (!$schema->hasTable(self::PARTICIPATIONS)) {
            $editor->addTable(Table::editor()
                ->setUnquotedName(self::PARTICIPATIONS)
                ->addColumn(self::string('table_ref', self::REFERENCE_LENGTH, $collation))
                ->addColumn(self::string('participant', self::REFERENCE_LENGTH, $collation))
                ->addColumn(self::text('lines_and_veils'))
                ->addColumn(self::text('consent'))
                ->addColumn(self::text('session_zero'))
                ->addColumn(self::date('first_answered_at'))
                ->addColumn(self::date('updated_at'))
                ->addColumn(self::integer('agreement_place', false))
                ->addColumn(self::integer('pact_place', false))
                ->addPrimaryKeyConstraint(self::primary('table_ref', 'participant'))
                ->addIndex(self::index('tilttek_table_safety_participation_participant', 'participant'))
                ->addIndex(self::unique('tilttek_table_safety_participation_agreement', 'table_ref', 'agreement_place'))
                ->addIndex(self::unique('tilttek_table_safety_participation_pact', 'table_ref', 'pact_place'))
                ->create());
        }

        if (!$schema->hasTable(self::SIGNALS)) {
            $editor->addTable(Table::editor()
                ->setUnquotedName(self::SIGNALS)
                ->addColumn(self::string('id', 32, $collation))
                ->addColumn(self::string('table_ref', self::REFERENCE_LENGTH, $collation))
                ->addColumn(self::string('kind', 32, $collation))
                ->addColumn(self::string('audience', 16, $collation))
                ->addColumn(self::date('raised_at'))
                ->addColumn(Column::editor()->setUnquotedName('raised_us')->setTypeName(Types::BIGINT)->create())
                ->addColumn(self::string('raised_by', self::REFERENCE_LENGTH, $collation, false))
                ->addColumn(self::date('acknowledged_at', false))
                ->addColumn(self::string('check_in', 32, $collation, false))
                ->addPrimaryKeyConstraint(self::primary('id'))
                ->addIndex(self::index('tilttek_table_safety_signal_table', 'table_ref', 'raised_us'))
                ->addIndex(self::index('tilttek_table_safety_signal_raised_by', 'raised_by'))
                ->addIndex(self::index('tilttek_table_safety_signal_check_in', 'check_in', 'kind'))
                ->create());
        }

        if (!$schema->hasTable(self::FEEDBACK)) {
            $editor->addTable(Table::editor()
                ->setUnquotedName(self::FEEDBACK)
                ->addColumn(self::string('table_ref', self::REFERENCE_LENGTH, $collation))
                ->addColumn(self::string('session', 64, $collation))
                ->addColumn(self::string('participant', self::REFERENCE_LENGTH, $collation))
                ->addColumn(self::text('feedback'))
                ->addColumn(self::date('first_given_at'))
                ->addColumn(self::date('given_at'))
                ->addColumn(self::integer('place'))
                ->addPrimaryKeyConstraint(self::primary('table_ref', 'session', 'participant'))
                ->addIndex(self::index('tilttek_table_safety_feedback_participant', 'participant'))
                ->addIndex(self::unique('tilttek_table_safety_feedback_place', 'table_ref', 'session', 'place'))
                ->create());
        }

        return $editor->create();
    }

    /**
     * @param non-empty-string      $name
     * @param non-empty-string|null $collation
     */
    private static function string(string $name, int $length, ?string $collation, bool $notNull = true): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::STRING)->setLength($length)->setCollation($collation)->setNotNull($notNull)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function text(string $name): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::TEXT)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function date(string $name, bool $notNull = true): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::DATETIME_IMMUTABLE)->setNotNull($notNull)->create();
    }

    /**
     * @param non-empty-string $name
     */
    private static function integer(string $name, bool $notNull = true): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName(Types::INTEGER)->setNotNull($notNull)->create();
    }

    /**
     * @param non-empty-string ...$columns
     */
    private static function primary(string ...$columns): PrimaryKeyConstraint
    {
        return PrimaryKeyConstraint::editor()->setUnquotedColumnNames(...$columns)->create();
    }

    /**
     * @param non-empty-string $name
     * @param non-empty-string ...$columns
     */
    private static function index(string $name, string ...$columns): Index
    {
        return Index::editor()->setUnquotedName($name)->setUnquotedColumnNames(...$columns)->create();
    }

    /**
     * @param non-empty-string $name
     * @param non-empty-string ...$columns
     */
    private static function unique(string $name, string ...$columns): Index
    {
        return Index::editor()->setUnquotedName($name)->setType(IndexType::UNIQUE)->setUnquotedColumnNames(...$columns)->create();
    }
}
