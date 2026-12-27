<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;

/**
 * The table of the counts, `tilttek_play_insights_tally`, added to the schema Doctrine generates so that the
 * application's migrations create it: one row per kind, day, name, part and outcome, with its total. It has no column
 * for a person or a session — the absence is the guarantee —, and its primary key, which starts with the kind and the
 * day, serves the reads by period.
 *
 * On MySQL and MariaDB, the identifiers and the codes take the `utf8mb4_bin` collation, so that two of them that differ
 * by case stay two.
 */
final class PlayInsightsTables
{
    public const string TALLIES = 'tilttek_play_insights_tally';

    private function __construct()
    {
    }

    /**
     * The schema with the table of the counts added, unless it has it already.
     * Without a platform, the columns keep the connection's default collation: the schema listener always gives the
     * platform of its connection.
     */
    public static function configure(Schema $schema, ?AbstractPlatform $platform = null): Schema
    {
        if ($schema->hasTable(self::TALLIES)) {
            return $schema;
        }

        $editor = $schema->edit();
        $collation = $platform instanceof AbstractMySQLPlatform ? 'utf8mb4_bin' : null;
        $editor->addTable(Table::editor()
            ->setUnquotedName(self::TALLIES)
            ->addColumn(Column::editor()->setUnquotedName('kind')->setTypeName(Types::STRING)->setLength(16)->setCollation($collation)->create())
            ->addColumn(Column::editor()->setUnquotedName('day')->setTypeName(Types::STRING)->setLength(10)->setFixed(true)->setCollation($collation)->create())
            ->addColumn(Column::editor()->setUnquotedName('name')->setTypeName(Types::STRING)->setLength(TallyKey::MAX_LENGTH)->setCollation($collation)->create())
            ->addColumn(Column::editor()->setUnquotedName('part')->setTypeName(Types::STRING)->setLength(TallyKey::MAX_LENGTH)->setCollation($collation)->create())
            ->addColumn(Column::editor()->setUnquotedName('outcome')->setTypeName(Types::STRING)->setLength(16)->setCollation($collation)->create())
            ->addColumn(Column::editor()->setUnquotedName('total')->setTypeName(Types::BIGINT)->create())
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('kind', 'day', 'name', 'part', 'outcome')->create())
            ->create());

        return $editor->create();
    }
}
