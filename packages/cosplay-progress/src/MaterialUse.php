<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * Material of the stash put into a step of a project: which material, which step, and how many of its units.
 */
final readonly class MaterialUse
{
    public string $material;

    public string $step;

    /**
     * @throws InvalidCosplayProgress when an identifier is out of its shape, or the quantity out of its range
     */
    public function __construct(string $material, string $step, public int $quantity)
    {
        $this->material = Text::identifier($material, 'A material identifier');
        $this->step = Text::identifier($step, 'A step identifier');

        if ($quantity < 1 || $quantity > Material::MAX_QUANTITY) {
            throw InvalidCosplayProgress::because(\sprintf('A use of material "%s" takes 1 to %d units.', $material, Material::MAX_QUANTITY));
        }
    }
}
