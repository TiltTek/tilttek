<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Override;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\Repository\LootDrawRepository;

/**
 * The draws in the table `tilttek_loot_draw`, through the entity manager; each save is flushed.
 */
final readonly class DoctrineLootDrawRepository implements LootDrawRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function get(string $id): ?LootDraw
    {
        return $this->entityManager->find(LootDraw::class, $id);
    }

    #[Override]
    public function save(LootDraw $draw): void
    {
        $this->entityManager->persist($draw);

        try {
            $this->entityManager->flush();
        } catch (OptimisticLockException $optimisticLockException) {
            // The flush writes everything the application changed, not only this draw.
            throw $optimisticLockException->getEntity() === $draw ? LootDrawRefused::changedMeanwhile($draw->id(), $optimisticLockException) : $optimisticLockException;
        }
    }

    #[Override]
    public function ofOrder(string $orderNumber): array
    {
        /** @var list<LootDraw> $draws */
        $draws = $this->entityManager->createQueryBuilder()
            ->select('d')
            ->from(LootDraw::class, 'd')
            // `utf8mb4_bin` ignores trailing spaces, which the lengths tell apart.
            ->where('d.orderNumber = :order AND LENGTH(d.orderNumber) = LENGTH(:order)')
            ->setParameter('order', $orderNumber)
            ->orderBy('d.line', 'ASC')
            ->addOrderBy('d.option', 'ASC')
            ->addOrderBy('d.unit', 'ASC')
            ->getQuery()
            ->getResult();

        return $draws;
    }
}
