<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * A material of a maker's stash — EVA foam, worbla, a wig, thread —: its name, the unit it is counted in, chosen by
 * the maker (cm, g, sheet), and the quantity left, in whole units.
 */
final readonly class Material
{
    public const int MAX_NAME = 200;

    public const int MAX_UNIT = 20;

    public const int MAX_QUANTITY = 1_000_000_000;

    public string $id;

    public string $name;

    public string $unit;

    /**
     * @throws InvalidCosplayProgress when the identifier, the name or the unit is out of its shape, or the quantity
     *                                out of its range
     */
    public function __construct(string $id, string $name, string $unit, public int $quantity = 0)
    {
        $this->id = Text::identifier($id, 'A material identifier');
        $this->name = Text::line($name, 'The name of a material', self::MAX_NAME);
        $this->unit = Text::line($unit, 'The unit of a material', self::MAX_UNIT);

        if ($quantity < 0 || $quantity > self::MAX_QUANTITY) {
            throw InvalidCosplayProgress::because(\sprintf('Material "%s" holds 0 to %d %s.', $id, self::MAX_QUANTITY, $this->unit));
        }
    }

    /**
     * @throws InvalidCosplayProgress when the quantity is out of its range
     */
    public function withQuantity(int $quantity): self
    {
        return new self($this->id, $this->name, $this->unit, $quantity);
    }
}
