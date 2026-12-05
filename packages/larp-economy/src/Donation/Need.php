<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Currency;
use Tilttek\Points\Exception\InvalidPoints;

/**
 * An item the campaign asks the players to bring — six ribbons, forty candles —: an exact quantity, and the character
 * points each unit received earns, in a currency of tilttek/points, the default one when none is named.
 */
final readonly class Need
{
    public const int MAX_QUANTITY = 10_000;

    public const int MAX_POINTS_PER_UNIT = 1_000_000;

    public const int MAX_LABEL_LENGTH = 200;

    public function __construct(
        public string $id,
        public string $label,
        public int $quantity,
        public int $pointsPerUnit,
        public ?string $currency = null,
        public bool $closed = false,
    ) {
        Identifier::check($id, 'need');

        if ('' === trim($label) || 1 !== preg_match('/^[^\x00-\x1F\x7F]{1,'.self::MAX_LABEL_LENGTH.'}$/uD', $label)) {
            throw InvalidLarpEconomy::because(\sprintf('The label of a need is 1 to %d characters of UTF-8 text without control characters.', self::MAX_LABEL_LENGTH));
        }

        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw InvalidLarpEconomy::because(\sprintf('A need asks for 1 to %d units; "%s" asks for %d.', self::MAX_QUANTITY, $id, $quantity));
        }

        if ($pointsPerUnit < 0 || $pointsPerUnit > self::MAX_POINTS_PER_UNIT) {
            throw InvalidLarpEconomy::because(\sprintf('A unit earns 0 to %d points; "%s" offers %d.', self::MAX_POINTS_PER_UNIT, $id, $pointsPerUnit));
        }

        if (null !== $currency) {
            try {
                Currency::checkCode($currency);
            } catch (InvalidPoints $invalid) {
                throw InvalidLarpEconomy::because($invalid->getMessage(), $invalid);
            }
        }
    }

    /**
     * The need closed: no pledge is accepted for it any more, while the items already accepted are still received.
     */
    public function close(): self
    {
        return new self($this->id, $this->label, $this->quantity, $this->pointsPerUnit, $this->currency, true);
    }

    /**
     * Reads the form `toArray()` writes.
     *
     * @param array<mixed> $need
     */
    public static function fromArray(array $need): self
    {
        $id = $need['id'] ?? null;
        $label = $need['label'] ?? null;
        $quantity = $need['quantity'] ?? null;
        $points = $need['points_per_unit'] ?? null;
        $currency = $need['currency'] ?? null;
        $closed = $need['closed'] ?? null;

        if (!\is_string($id) || !\is_string($label) || !\is_int($quantity) || !\is_int($points) || !\array_key_exists('currency', $need) || (null !== $currency && !\is_string($currency)) || !\is_bool($closed) || 6 !== \count($need)) {
            throw InvalidLarpEconomy::because('A need is read from its "id", "label", "quantity", "points_per_unit", "currency" and "closed", nothing else.');
        }

        return new self($id, $label, $quantity, $points, $currency, $closed);
    }

    /**
     * @return array{id: string, label: string, quantity: int, points_per_unit: int, currency: ?string, closed: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'quantity' => $this->quantity,
            'points_per_unit' => $this->pointsPerUnit,
            'currency' => $this->currency,
            'closed' => $this->closed,
        ];
    }
}
