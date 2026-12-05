<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Account;
use Tilttek\Points\AccountType;

/**
 * Who holds a purse: a character, through the reference of its sheet, or a holder the game plays — a merchant, the
 * bank, a guild chest —, through its code.
 */
final readonly class Holder
{
    /**
     * The kind of reference written for a holder the game plays; no character reference is of this kind.
     */
    public const string NPC = 'npc';

    /**
     * The prefix of the ledger account of a holder the game plays.
     */
    public const string NPC_ACCOUNT = 'larp-economy.npc.';

    private function __construct(
        public ?ResourceReference $character,
        public ?string $npc,
    ) {
    }

    public static function character(ResourceReference $character): self
    {
        if (self::NPC === $character->key) {
            throw InvalidLarpEconomy::because(\sprintf('A character is a reference of another kind than "%s", which names the holders the game plays.', self::NPC));
        }

        return new self($character, null);
    }

    /**
     * A holder the game plays, by its code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter
     * or a digit.
     */
    public static function npc(string $code): self
    {
        if (1 !== preg_match('/^[a-z0-9][a-z0-9_.-]{0,63}$/D', $code)) {
            throw InvalidLarpEconomy::because(\sprintf('"%s" is not the code of a holder the game plays: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter or a digit.', $code));
        }

        return new self(null, $code);
    }

    /**
     * The holder of a ledger account: a member account, or the redemption account of a holder the game plays.
     */
    public static function fromAccount(Account $account): self
    {
        $reference = $account->memberReference();

        if ($reference instanceof ResourceReference) {
            return self::character($reference);
        }

        if (AccountType::Redemption === $account->type && str_starts_with($account->name, self::NPC_ACCOUNT)) {
            return self::npc(substr($account->name, \strlen(self::NPC_ACCOUNT)));
        }

        throw InvalidLarpEconomy::because(\sprintf('The account "%s" holds no purse.', $account->toString()));
    }

    /**
     * Reads the form `toString()` writes.
     */
    public static function fromString(string $holder): self
    {
        try {
            $reference = ResourceReference::fromString($holder);
        } catch (InvalidResource $invalidResource) {
            throw InvalidLarpEconomy::because($invalidResource->getMessage(), $invalidResource);
        }

        return self::NPC === $reference->key ? self::npc($reference->id) : self::character($reference);
    }

    public function isCharacter(): bool
    {
        return $this->character instanceof ResourceReference;
    }

    /**
     * The ledger account of the purse.
     */
    public function account(): Account
    {
        return $this->character instanceof ResourceReference ? Account::member($this->character) : Account::redemption(self::NPC_ACCOUNT.$this->npc);
    }

    public function equals(self $other): bool
    {
        return $this->toString() === $other->toString();
    }

    /**
     * The reference of the character, or "npc:" and the code of the holder the game plays.
     */
    public function toString(): string
    {
        return $this->character?->toString() ?? self::NPC.':'.$this->npc;
    }
}
