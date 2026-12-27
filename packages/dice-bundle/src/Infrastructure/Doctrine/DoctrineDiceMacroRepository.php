<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Dice\Exception\InvalidDefinition;
use Tilttek\DiceBundle\Domain\MacroLevel;
use Tilttek\DiceBundle\Domain\Model\DiceMacro;
use Tilttek\DiceBundle\Domain\Repository\DiceMacroRepository;

/**
 * The macros in the table `tilttek_dice_macro`, through the entity manager; each save, removal and erasure is flushed.
 */
final readonly class DoctrineDiceMacroRepository implements DiceMacroRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function get(MacroLevel $level, ResourceReference $owner, string $name): ?DiceMacro
    {
        $macro = $this->entityManager->find(DiceMacro::class, ['level' => $level->value, 'owner' => $owner->toString(), 'name' => $name]);

        // MySQL's `utf8mb4_bin` ignores the spaces that end a text: the row found may be that of `member:ann` when `member:ann ` is asked for.
        return $macro instanceof DiceMacro && $macro->is($level, $owner, $name) ? $macro : null;
    }

    /**
     * @throws InvalidDefinition when an owner whose reference differs by final spaces only has the macro, on a database
     *                           that ignores them
     */
    #[Override]
    public function save(DiceMacro $macro): void
    {
        // Before the flush, whose failure would close the entity manager.
        if (!$this->entityManager->contains($macro) && $this->takenByAnother($macro)) {
            throw InvalidDefinition::because(\sprintf('The macro "%s" is kept for an owner whose reference differs by final spaces only, and MySQL and MariaDB take the two for the same: give each owner its own.', $macro->name()));
        }

        $this->entityManager->persist($macro);
        $this->entityManager->flush();
    }

    #[Override]
    public function remove(DiceMacro $macro): void
    {
        $this->entityManager->remove($macro);
        $this->entityManager->flush();
    }

    #[Override]
    public function ofOwner(MacroLevel $level, ResourceReference $owner): array
    {
        /** @var list<DiceMacro> */
        return $this->ofReference($owner)
            ->andWhere('macro.level = :level')
            ->orderBy('macro.name', 'ASC')
            ->setParameter('level', $level->value)
            ->getQuery()
            ->getResult();
    }

    #[Override]
    public function eraseOwner(ResourceReference $owner): int
    {
        /** @var list<DiceMacro> $macros */
        $macros = $this->ofReference($owner)->getQuery()->getResult();

        foreach ($macros as $macro) {
            $this->entityManager->remove($macro);
        }

        $this->entityManager->flush();

        return \count($macros);
    }

    private function ofReference(ResourceReference $owner): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()
            ->select('macro')
            ->from(DiceMacro::class, 'macro')
            ->where('macro.owner = :owner AND LENGTH(macro.owner) = LENGTH(:owner)')
            ->setParameter('owner', $owner->toString());
    }

    private function takenByAnother(DiceMacro $macro): bool
    {
        return [] !== $this->entityManager->createQueryBuilder()
            ->select('macro.name')
            ->from(DiceMacro::class, 'macro')
            ->where('macro.level = :level AND macro.name = :name AND macro.owner = :owner AND LENGTH(macro.owner) <> LENGTH(:owner)')
            ->setParameter('level', $macro->level()->value)
            ->setParameter('name', $macro->name())
            ->setParameter('owner', $macro->owner()->toString())
            ->getQuery()
            ->getScalarResult();
    }
}
