<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;
use Tilttek\CosplayProgress\Exception\UnknownItem;

/**
 * The materials a maker keeps, shared by all their projects: what they hold, restocked as they buy, taken as their
 * steps use it.
 */
final readonly class Stash
{
    public const int MAX_MATERIALS = 1_000;

    public string $owner;

    /** @var list<Material> */
    public array $materials;

    /**
     * @param list<Material> $materials
     *
     * @throws InvalidCosplayProgress when the owner is out of its shape, or the materials are too many or not distinct
     */
    public function __construct(string $owner, array $materials = [])
    {
        $this->owner = Text::identifier($owner, 'A member identifier');

        if (\count($materials) > self::MAX_MATERIALS) {
            throw InvalidCosplayProgress::because(\sprintf('The stash of "%s" holds %d materials at most.', $owner, self::MAX_MATERIALS));
        }

        $seen = [];

        foreach ($materials as $material) {
            if (isset($seen[$material->id])) {
                throw InvalidCosplayProgress::because(\sprintf('The stash of "%s" holds the material "%s" twice.', $owner, $material->id));
            }

            $seen[$material->id] = $material->id;
        }

        $this->materials = $materials;
    }

    /**
     * @throws UnknownItem when the stash holds no such material
     */
    public function material(string $id): Material
    {
        return array_find($this->materials, static fn (Material $material): bool => $material->id === $id) ?? throw UnknownItem::material($this->owner, $id);
    }

    /**
     * @throws ProgressRefused        when the stash already holds a material of this identifier
     * @throws InvalidCosplayProgress when the stash already holds as many materials as it may
     */
    public function add(Material $material): self
    {
        if (array_find($this->materials, static fn (Material $held): bool => $held->id === $material->id) instanceof Material) {
            throw ProgressRefused::because(\sprintf('The stash of "%s" already holds the material "%s".', $this->owner, $material->id));
        }

        return new self($this->owner, [...$this->materials, $material]);
    }

    /**
     * @throws UnknownItem            when the stash holds no such material
     * @throws InvalidCosplayProgress when the quantity is not positive, or the material would hold more than it may
     */
    public function restock(string $id, int $quantity): self
    {
        $material = $this->material($id);

        return $this->replaced($material->withQuantity($material->quantity + $this->positive($quantity)));
    }

    /**
     * @throws UnknownItem            when the stash holds no such material
     * @throws InvalidCosplayProgress when the quantity is not positive
     * @throws ProgressRefused        when the material holds fewer units than taken
     */
    public function take(string $id, int $quantity): self
    {
        $material = $this->material($id);

        if ($material->quantity < $this->positive($quantity)) {
            throw ProgressRefused::because(\sprintf('The stash of "%s" holds %d %s of "%s", not %d.', $this->owner, $material->quantity, $material->unit, $id, $quantity));
        }

        return $this->replaced($material->withQuantity($material->quantity - $quantity));
    }

    private function replaced(Material $material): self
    {
        return new self($this->owner, array_map(static fn (Material $held): Material => $held->id === $material->id ? $material : $held, $this->materials));
    }

    /**
     * @throws InvalidCosplayProgress when the quantity is not positive
     */
    private function positive(int $quantity): int
    {
        return $quantity >= 1 ? $quantity : throw InvalidCosplayProgress::because(\sprintf('A quantity restocked or taken is at least 1, not %d.', $quantity));
    }
}
