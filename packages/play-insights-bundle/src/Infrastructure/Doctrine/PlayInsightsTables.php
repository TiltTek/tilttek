<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Doctrine;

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
 */
final class PlayInsightsTables
{
    public const string TALLIES = 'tilttek_play_insights_tally';

    private function __construct()
    {
    }

    /**
     * The schema with the table of the counts added, unless it has it already.
     */
    public static function configure(Schema $schema): Schema
    {
        if ($schema->hasTable(self::TALLIES)) {
            return $schema;
        }

        $editor = $schema->edit();
        $editor->addTable(Table::editor()
            ->setUnquotedName(self::TALLIES)
            ->addColumn(Column::editor()->setUnquotedName('kind')->setTypeName(Types::STRING)->setLength(16)->create())
            ->addColumn(Column::editor()->setUnquotedName('day')->setTypeName(Types::STRING)->setLength(10)->setFixed(true)->create())
            ->addColumn(Column::editor()->setUnquotedName('name')->setTypeName(Types::STRING)->setLength(TallyKey::MAX_LENGTH)->create())
            ->addColumn(Column::editor()->setUnquotedName('part')->setTypeName(Types::STRING)->setLength(TallyKey::MAX_LENGTH)->create())
            ->addColumn(Column::editor()->setUnquotedName('outcome')->setTypeName(Types::STRING)->setLength(16)->create())
            ->addColumn(Column::editor()->setUnquotedName('total')->setTypeName(Types::BIGINT)->create())
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('kind', 'day', 'name', 'part', 'outcome')->create())
            ->create());

        return $editor->create();
    }
}
