<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\ORM\EntityManager;
use InvalidArgumentException;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\DoctrineTowerDropRepository;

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

    public function testTheTowerOfATableIsNeverThatOfAnother(): void
    {
        $repository = new DoctrineTowerDropRepository($this->entityManager);
        $repository->append(self::reference('friday'), 'aaaa', self::reference('ann'), self::at());
        self::assertSame(1, $repository->renew(self::reference('friday')));
        $this->entityManager->clear();

        self::assertSame([], $repository->after(self::reference('friday '), 0, 10));
        self::assertSame([], $repository->latest(self::reference('friday '), 10));
        self::assertNull($repository->at(self::reference('friday '), 1));
        self::assertSame(0, $repository->generation(self::reference('friday ')));
        $this->assertRefused(static fn (): TowerDrop => $repository->append(self::reference('friday '), 'bbbb', null, self::at()));
        $this->assertRefused(static fn (): int => $repository->renew(self::reference('friday ')));

        self::assertCount(1, $repository->after(self::reference('friday'), 0, 10));
        self::assertCount(1, $repository->latest(self::reference('friday'), 10));
        self::assertSame('aaaa', $repository->at(self::reference('friday'), 1)?->roll());
        self::assertSame(1, $repository->generation(self::reference('friday')));
    }

    public function testTheDropsOfARollerAreNeverThoseOfAnother(): void
    {
        $repository = new DoctrineTowerDropRepository($this->entityManager);
        $repository->append(self::reference('friday'), 'aaaa', self::reference('ann'), self::at());

        $this->entityManager->clear();

        self::assertSame(0, $repository->eraseRoller(self::reference('ann ')));
        self::assertSame(1, $repository->eraseRoller(self::reference('ann')));
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (InvalidArgumentException $invalidArgumentException) {
            self::assertStringContainsString('final spaces', $invalidArgumentException->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }

    private static function reference(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
