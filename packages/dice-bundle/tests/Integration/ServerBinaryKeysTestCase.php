<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Parser\DiceParser;
use Tilttek\Dice\Replay\Replayer;
use Tilttek\DiceBundle\Domain\MacroLevel;
use Tilttek\DiceBundle\Domain\Model\DiceMacro;
use Tilttek\DiceBundle\Domain\Model\RecordedRoll;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineDiceMacroRepository;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineRecordedRollRepository;
use Tilttek\DiceBundle\Tests\Unit\Fixture\ScriptedEngine;

/**
 * References that differ by case or accents on a real server read from the environment: what is kept under one is never
 * given for the other, and the tables of the version before are migrated with their rows kept.
 */
abstract class ServerBinaryKeysTestCase extends TestCase
{
    private ?EntityManager $entityManager = null;

    /**
     * The variable of the server's URL.
     */
    abstract protected function variable(): string;

    #[Override]
    protected function tearDown(): void
    {
        $this->entityManager?->getConnection()->close();
        $this->entityManager = null;
    }

    public function testTheMacrosAndTheRollsOfAnOwnerAreNeverThoseOfAnother(): void
    {
        $entityManager = Server::fresh($this->variable());
        $this->entityManager = $entityManager;
        $this->fill($entityManager);
        $macros = new DoctrineDiceMacroRepository($entityManager);
        $rolls = new DoctrineRecordedRollRepository($entityManager);

        foreach (['Müller', 'muller'] as $near) {
            self::assertNull($macros->get(MacroLevel::Member, $this->reference($near), 'attack'));
            self::assertSame([], $macros->ofOwner(MacroLevel::Member, $this->reference($near)));
            self::assertSame(0, $macros->eraseOwner($this->reference($near)));
            self::assertSame([], $rolls->ofOwner($this->reference($near), 10));
            self::assertSame([], $rolls->ofContext($this->reference($near), 10));
            self::assertSame(0, $rolls->eraseOwner($this->reference($near)));
            $macros->save(DiceMacro::define(MacroLevel::Member, $this->reference($near), 'attack', '1d4'));
        }

        $entityManager->clear();
        self::assertSame('1d20+5', $macros->get(MacroLevel::Member, $this->reference('müller'), 'attack')?->expression());
        self::assertCount(1, $rolls->ofOwner($this->reference('müller'), 10));
        self::assertCount(1, $rolls->ofContext($this->reference('müller'), 10));
    }

    public function testTheTablesOfTheVersionBeforeAreMigratedWithTheirRowsKept(): void
    {
        $entityManager = Server::before($this->variable());
        $this->entityManager = $entityManager;
        $connection = $entityManager->getConnection();
        $this->fill($entityManager);
        $manager = $connection->createSchemaManager();

        foreach (new SchemaTool($entityManager)->getSchemaFromMetadata($entityManager->getMetadataFactory()->getAllMetadata())->getTables() as $table) {
            $name = $table->getObjectName()->getUnqualifiedName()->getValue();
            $rows = $connection->fetchAllAssociative('SELECT * FROM '.$name);
            self::assertNotSame([], $rows, $name);

            $manager->alterTable($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $table));

            self::assertTrue($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $table)->isEmpty(), $name);
            self::assertEqualsCanonicalizing($rows, $connection->fetchAllAssociative('SELECT * FROM '.$name), $name);
        }

        foreach ([[DiceMacro::TABLE, 'owner'], [RecordedRoll::TABLE, 'owner'], [RecordedRoll::TABLE, 'context']] as [$table, $column]) {
            self::assertSame([], $connection->fetchFirstColumn('SELECT '.$column.' FROM '.$table.' WHERE '.$column.' = ?', ['member:Müller']), $column);
            self::assertSame([], $connection->fetchFirstColumn('SELECT '.$column.' FROM '.$table.' WHERE '.$column.' = ?', ['member:muller']), $column);
            self::assertNotSame([], $connection->fetchFirstColumn('SELECT '.$column.' FROM '.$table.' WHERE '.$column.' = ?', ['member:müller']), $column);
        }
    }

    private function fill(EntityManager $entityManager): void
    {
        new DoctrineDiceMacroRepository($entityManager)->save(DiceMacro::define(MacroLevel::Member, $this->reference('müller'), 'attack', '1d20+5'));
        new DoctrineRecordedRollRepository($entityManager)->save($this->roll(1, 'müller', 'müller'));
        $entityManager->clear();
    }

    private function roll(int $first, string $owner, string $context): RecordedRoll
    {
        $roll = new Replayer()->roll(new DiceParser()->parse('3d6+1'), ScriptedEngine::randomizer(...range($first, $first + 11)));

        return RecordedRoll::record($roll, $this->reference($owner), new DateTimeImmutable('2026-11-12 20:00:00 UTC'), $this->reference($context));
    }

    private function reference(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
