<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit\Adapter;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Conditions\ConditionCatalogue;
use Tilttek\Conditions\ConditionDefinition;
use Tilttek\GmScreen\Adapter\ConditionsIndex;
use Tilttek\GmScreen\Adapter\ReferenceTablesIndex;
use Tilttek\ReferenceTables\Cell;
use Tilttek\ReferenceTables\Column;
use Tilttek\ReferenceTables\ColumnKind;
use Tilttek\ReferenceTables\Lookup;
use Tilttek\ReferenceTables\ReferenceTable;
use Tilttek\ReferenceTables\Row;
use Tilttek\ReferenceTables\TableCatalogue;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

#[CoversClass(ReferenceTablesIndex::class)]
#[CoversClass(ConditionsIndex::class)]
final class AdaptersTest extends TestCase
{
    public function testTheTableIndexReadsATableCatalogueByKey(): void
    {
        $index = new ReferenceTablesIndex(new TableCatalogue(new ReferenceTable(
            'armor',
            new Translations(['en' => 'Armor']),
            new Provenance('Test', Licence::Owned),
            [new Column('defence', new Translations(['en' => 'Defence']), ColumnKind::Number)],
            Lookup::Key,
            [Row::keyed('plate', ['defence' => Cell::number(5)])],
        )));

        self::assertTrue($index->has('armor'));
        self::assertFalse($index->has('reaction'));
    }

    public function testTheConditionIndexReadsAConditionCatalogueByIdentifier(): void
    {
        $index = new ConditionsIndex(new ConditionCatalogue([new ConditionDefinition('prone'), new ConditionDefinition('blinded')]));

        self::assertTrue($index->has('prone'));
        self::assertTrue($index->has('blinded'));
        self::assertFalse($index->has('frightened'));
    }
}
