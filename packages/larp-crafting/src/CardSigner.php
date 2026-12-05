<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use DateTimeImmutable;
use SensitiveParameter;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;

/**
 * Signs the item cards of a game and checks them: a code of 12 characters of Crockford's base 32, the first 60 bits of
 * an HMAC-SHA-256 of the serial number, the item and the expiry, under a key derived by HKDF from the game's secret.
 * Cards signed under up to four previous secrets still check, so a secret can be replaced during a game.
 */
final readonly class CardSigner
{
    /** The fewest bytes of a secret. */
    public const int MIN_SECRET_BYTES = 32;

    /** The most previous secrets still accepted. */
    public const int MAX_PREVIOUS = 4;

    private const string INFO = 'tilttek/larp-crafting item card';

    /** @var non-empty-list<string> the derived keys, the current one first */
    private array $keys;

    /**
     * @param list<string> $previous the secrets replaced, still accepted when checking
     *
     * @throws InvalidLarpCrafting
     */
    public function __construct(
        #[SensitiveParameter]
        string $secret,
        #[SensitiveParameter]
        array $previous = [],
    ) {
        if (\count($previous) > self::MAX_PREVIOUS) {
            throw InvalidLarpCrafting::because(\sprintf('At most %d previous secrets are accepted; %d were given.', self::MAX_PREVIOUS, \count($previous)));
        }

        $keys = [];

        foreach ([$secret, ...$previous] as $one) {
            if (\strlen($one) < self::MIN_SECRET_BYTES) {
                throw InvalidLarpCrafting::because(\sprintf('A secret of the item cards is at least %d bytes.', self::MIN_SECRET_BYTES));
            }

            $keys[] = hash_hkdf('sha256', $one, 32, self::INFO);
        }

        $this->keys = $keys;
    }

    /**
     * The code of a card under the current secret.
     *
     * @throws InvalidLarpCrafting when the serial number or the item is out of its shape
     */
    public function sign(string $serial, string $item, ?DateTimeImmutable $expiresAt = null): string
    {
        if (Crockford::normalize($serial) !== $serial) {
            throw InvalidLarpCrafting::because(\sprintf("A serial number is %d characters of Crockford's base 32.", Crockford::LENGTH));
        }

        return $this->code($this->keys[0], $serial, Text::code($item, 'an item'), $expiresAt);
    }

    /**
     * Checks a card as the staff reads it: the code typed back, spaces, hyphens and the letters I, L and O forgiven,
     * compared in constant time under each accepted secret.
     */
    public function check(string $serial, string $item, ?DateTimeImmutable $expiresAt, string $code, DateTimeImmutable $now): CardCheck
    {
        $serial = Crockford::normalize($serial);
        $code = Crockford::normalize($code);

        if (null === $serial || null === $code || !Text::isCode($item)) {
            return CardCheck::Invalid;
        }

        $genuine = false;

        foreach ($this->keys as $key) {
            $genuine = hash_equals($this->code($key, $serial, $item, $expiresAt), $code) || $genuine;
        }

        return match (true) {
            !$genuine => CardCheck::Invalid,
            $expiresAt instanceof DateTimeImmutable && $now >= $expiresAt => CardCheck::Expired,
            default => CardCheck::Valid,
        };
    }

    private function code(string $key, string $serial, string $item, ?DateTimeImmutable $expiresAt): string
    {
        return Crockford::encode(hash_hmac('sha256', $serial."\n".$item."\n".($expiresAt?->getTimestamp() ?? ''), $key, true));
    }
}
