<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\DiceBundle\Domain\Model\RecordedRoll;
use Tilttek\DiceBundle\Domain\Repository\RecordedRollRepository;

/**
 * The journal in the table `tilttek_dice_roll`, through the entity manager; each save and erasure is flushed.
 */
final readonly class DoctrineRecordedRollRepository implements RecordedRollRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function get(string $id): ?RecordedRoll
    {
        return $this->entityManager->find(RecordedRoll::class, $id);
    }

    #[Override]
    public function getMany(array $ids): array
    {
        $ids = array_unique($ids);
        $found = [];

        foreach ($this->entityManager->getRepository(RecordedRoll::class)->findBy(['id' => $ids]) as $roll) {
            $found[$roll->id()] = $roll;
        }

        return array_values(array_filter(array_map(static fn (string $id): ?RecordedRoll => $found[$id] ?? null, $ids)));
    }

    #[Override]
    public function save(RecordedRoll $roll): void
    {
        $this->entityManager->persist($roll);
        $this->entityManager->flush();
    }

    #[Override]
    public function ofOwner(ResourceReference $owner, int $limit): array
    {
        return $this->latest('owner', $owner, $limit);
    }

    #[Override]
    public function ofContext(ResourceReference $context, int $limit): array
    {
        return $this->latest('context', $context, $limit);
    }

    #[Override]
    public function eraseOwner(ResourceReference $owner): int
    {
        $rolls = $this->latest('owner', $owner);

        foreach ($rolls as $roll) {
            $this->entityManager->remove($roll);
        }

        $this->entityManager->flush();

        return \count($rolls);
    }

    /**
     * The rolls whose owner or context is the reference, the latest first. MySQL's `utf8mb4_bin` ignores the spaces that end a text,
     * which the lengths tell apart.
     *
     * @param 'owner'|'context' $field
     *
     * @return list<RecordedRoll>
     */
    private function latest(string $field, ResourceReference $reference, ?int $limit = null): array
    {
        /** @var list<RecordedRoll> */
        return $this->entityManager->createQueryBuilder()
            ->select('roll')
            ->from(RecordedRoll::class, 'roll')
            ->where(\sprintf('roll.%1$s = :reference AND LENGTH(roll.%1$s) = LENGTH(:reference)', $field))
            ->orderBy('roll.rolledAt', 'DESC')
            ->addOrderBy('roll.id', 'ASC')
            ->setParameter('reference', $reference->toString())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
