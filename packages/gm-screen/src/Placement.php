<?php

declare(strict_types=1);

namespace Tilttek\GmScreen;

use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Internal\Identifier;

/**
 * Where a panel goes on its screen: before or after another panel, by its key. A panel without a placement keeps the
 * place it was given among the others.
 */
final readonly class Placement
{
    /**
     * @param string $panel the key of the panel this one goes next to
     *
     * @throws InvalidScreen when the key is not one
     */
    public function __construct(public Side $side, public string $panel)
    {
        Identifier::key($panel);
    }

    /**
     * @throws InvalidScreen when the key is not one
     */
    public static function before(string $panel): self
    {
        return new self(Side::Before, $panel);
    }

    /**
     * @throws InvalidScreen when the key is not one
     */
    public static function after(string $panel): self
    {
        return new self(Side::After, $panel);
    }

    public function equals(?self $other): bool
    {
        return $other instanceof self && $other->side === $this->side && $other->panel === $this->panel;
    }
}
