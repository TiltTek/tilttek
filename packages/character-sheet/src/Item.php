<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Internal\Identifier;
use Tilttek\CharacterSheet\Internal\Text;

/**
 * A piece of equipment on a sheet: its name, how many the character has, whether it is equipped, and what it gives to
 * the stats the formulas read as `gear.<stat>` while it is.
 *
 * What an item gives counts once, whatever its quantity: ten arrows give no more than one.
 */
final readonly class Item
{
    /** The most stats one item gives to. */
    public const int MAX_BONUSES = 16;

    /** The largest amount, positive or negative, an item gives to a stat. */
    public const int MAX_BONUS = 1_000;

    /** The most of one item a sheet holds. */
    public const int MAX_QUANTITY = 10_000;

    /**
     * @param string             $id       the item's identifier on the sheet
     * @param string             $name     1 to 120 characters
     * @param int                $quantity 1 to 10 000
     * @param array<string, int> $bonuses  what it gives while equipped, by stat, up to 16 stats of -1 000 to 1 000 each
     *
     * @throws InvalidSheet when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $quantity = 1,
        public bool $equipped = false,
        public array $bonuses = [],
    ) {
        Identifier::check($id, 'an item');
        Text::name($name, 'The name of an item');

        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw InvalidSheet::because(\sprintf('The quantity of an item is 1 to %d.', self::MAX_QUANTITY));
        }

        if (\count($bonuses) > self::MAX_BONUSES) {
            throw InvalidSheet::because(\sprintf('An item gives to %d stats at most.', self::MAX_BONUSES));
        }

        foreach ($bonuses as $stat => $amount) {
            Text::key($stat, 'a stat');

            if (abs($amount) > self::MAX_BONUS) {
                throw InvalidSheet::because(\sprintf('An item gives -%d to %d to a stat.', self::MAX_BONUS, self::MAX_BONUS));
            }
        }
    }

    public function withEquipped(bool $equipped): self
    {
        return new self($this->id, $this->name, $this->quantity, $equipped, $this->bonuses);
    }
}
