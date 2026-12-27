<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\ORM\EntityManager;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Exception\InvalidDefinition;
use Tilttek\Dice\Parser\DiceParser;
use Tilttek\Dice\Replay\Replayer;
use Tilttek\DiceBundle\Domain\MacroLevel;
use Tilttek\DiceBundle\Domain\Model\DiceMacro;
use Tilttek\DiceBundle\Domain\Model\RecordedRoll;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineDiceMacroRepository;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineRecordedRollRepository;
use Tilttek\DiceBundle\Tests\Unit\Fixture\ScriptedEngine;

/**
 * Two references that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected EntityManager $entityManager;

    /**
     * An entity manager on the tables of the bundle, empty.
     */
    abstract protected function entityManager(): EntityManager;

    #[Override]
    protected function setUp(): void
    {
        $this->entityManager = $this->entityManager();
    }

    public function testTheMacrosOfAnOwnerAreNeverThoseOfAnother(): void
    {
        $repository = new DoctrineDiceMacroRepository($this->entityManager);
        $macro = DiceMacro::define(MacroLevel::Member, self::reference('ann'), 'attack', '1d20+5');
        $repository->save($macro);
        $this->entityManager->clear();

        self::assertNull($repository->get(MacroLevel::Member, self::reference('ann '), 'attack'));
        self::assertSame([], $repository->ofOwner(MacroLevel::Member, self::reference('ann ')));
        $this->assertRefused(static fn () => $repository->save(DiceMacro::define(MacroLevel::Member, self::reference('ann '), 'attack', '1d4')));
        $repository->save(DiceMacro::define(MacroLevel::Member, self::reference('ann '), 'parry', '1d4'));
        $repository->save(DiceMacro::define(MacroLevel::Site, self::reference('ann '), 'attack', '1d4'));
        self::assertSame(2, $repository->eraseOwner(self::reference('ann ')));
        $this->entityManager->clear();

        $kept = $repository->get(MacroLevel::Member, self::reference('ann'), 'attack');
        self::assertEquals($macro, $kept);
        self::assertEquals([$macro], $repository->ofOwner(MacroLevel::Member, self::reference('ann')));
        self::assertInstanceOf(DiceMacro::class, $kept);
        $kept->redefine('1d20+6');
        $repository->save($kept);
        self::assertSame(1, $repository->eraseOwner(self::reference('ann')));
    }

    public function testTheRollsOfAnOwnerAndOfAContextAreNeverThoseOfAnother(): void
    {
        $repository = new DoctrineRecordedRollRepository($this->entityManager);
        $repository->save($this->roll(1, 'ann', 'friday'));

        $this->entityManager->clear();

        self::assertSame([], $repository->ofOwner(self::reference('ann '), 10));
        self::assertSame([], $repository->ofContext(self::reference('friday '), 10));
        self::assertSame(0, $repository->eraseOwner(self::reference('ann ')));

        self::assertCount(1, $repository->ofOwner(self::reference('ann'), 10));
        self::assertCount(1, $repository->ofContext(self::reference('friday'), 10));
        self::assertSame(1, $repository->eraseOwner(self::reference('ann')));
    }

    private function roll(int $first, string $owner, string $context): RecordedRoll
    {
        $roll = new Replayer()->roll(new DiceParser()->parse('3d6+1'), ScriptedEngine::randomizer(...range($first, $first + 11)));

        return RecordedRoll::record($roll, self::reference($owner), $this->at(), self::reference($context));
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (InvalidDefinition $invalidDefinition) {
            self::assertStringContainsString('final spaces', $invalidDefinition->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }

    private static function reference(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private function at(string $moment = '2026-11-12 20:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
