<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\LarpEconomy\Event\CoinsMoved;
use Tilttek\LarpEconomy\Exception\CoinMovementConflict;
use Tilttek\LarpEconomy\Exception\InsufficientCoins;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Account;
use Tilttek\Points\Exception\InsufficientPoints;
use Tilttek\Points\Exception\InvalidPoints;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Ledger\Ledger;
use Tilttek\Points\LedgerEntry;
use Tilttek\Points\Movement;
use Tilttek\Points\MovementKey;
use Tilttek\Points\MovementKind;
use Tilttek\Points\Recorded;

/**
 * The money of a LARP, kept in the double-entry ledger of tilttek/points: every coin is struck by the mint, moves from
 * one purse to another, and leaves the game only into the sink, so the purses always sum to what is in circulation.
 * Each movement is written once under its key; a purse never goes below zero. The coins are never worth real money.
 */
final readonly class Economy
{
    public const string MINT = 'larp-economy.mint';

    public const string SINK = 'larp-economy.sink';

    public const string KEY_PREFIX = 'larp-economy.coins:';

    public const int MAX_KEY_LENGTH = 200;

    public const int MAX_CAUSE_LENGTH = 255;

    public const int MAX_STATEMENT = 1000;

    public const int MAX_AUDITED = 10_000;

    public function __construct(
        private Ledger $ledger,
        private ClockInterface $clock,
        private EventDispatcherInterface $dispatcher,
        public CoinSystem $system,
    ) {
    }

    /**
     * Strikes new coins into a purse: the start of a game, a quest reward.
     *
     * @throws CoinMovementConflict when the key is written for another movement
     * @throws InvalidLarpEconomy   when the amount, the key or the cause is out of its bounds
     */
    public function mint(Holder $to, int $amount, string $key, ?string $cause = null): CoinMovement
    {
        return $this->move(MovementKind::Granted, Account::issuance(self::MINT), $to->account(), $amount, $key, $cause, false);
    }

    /**
     * Pays coins from one purse to another: a purchase from a merchant, a loan from the bank, a wage.
     *
     * @throws InsufficientCoins    when the purse paid from does not hold the amount
     * @throws CoinMovementConflict when the key is written for another movement
     * @throws InvalidLarpEconomy   when the amount, the key or the cause is out of its bounds
     */
    public function pay(Holder $from, Holder $to, int $amount, string $key, ?string $cause = null): CoinMovement
    {
        return $this->move(MovementKind::Transferred, $from->account(), $to->account(), $amount, $key, $cause, true);
    }

    /**
     * Takes coins out of the game, into the sink: a tax, a fine, a toll.
     *
     * @throws InsufficientCoins    when the purse does not hold the amount
     * @throws CoinMovementConflict when the key is written for another movement
     * @throws InvalidLarpEconomy   when the amount, the key or the cause is out of its bounds
     */
    public function withdraw(Holder $from, int $amount, string $key, ?string $cause = null): CoinMovement
    {
        return $this->move(MovementKind::Spent, $from->account(), Account::redemption(self::SINK), $amount, $key, $cause, true);
    }

    /**
     * What the purse holds, in base units.
     */
    public function balance(Holder $holder): int
    {
        return $this->ledger->balance($holder->account(), $this->system->currency);
    }

    /**
     * What the purse holds, in the fewest coins.
     */
    public function purse(Holder $holder): Coins
    {
        return $this->system->split($this->balance($holder));
    }

    /**
     * The movements of the purse after a position, oldest first, 1 to 1000 of them.
     *
     * @return list<CoinMove>
     */
    public function statement(Holder $holder, int $after = 0, int $limit = 50): array
    {
        if ($limit > self::MAX_STATEMENT) {
            throw InvalidLarpEconomy::because(\sprintf('A statement holds at most %d movements; %d is too many.', self::MAX_STATEMENT, $limit));
        }

        $account = $holder->account();

        try {
            $entries = $this->ledger->statement($account, $this->system->currency, $after, $limit);
        } catch (InvalidPoints $invalidPoints) {
            throw InvalidLarpEconomy::because($invalidPoints->getMessage(), $invalidPoints);
        }

        return array_map(static function (LedgerEntry $entry) use ($account): CoinMove {
            $movement = $entry->movement;
            $counterpart = $movement->credit->equals($account) ? $movement->debit : $movement->credit;

            return new CoinMove($entry->position, self::callerKey($movement->key), $movement->amountFor($account), $counterpart->toString(), $movement->occurredAt, $movement->cause);
        }, $entries);
    }

    /**
     * What was struck, what was withdrawn, and what remains in the purses.
     */
    public function circulation(): Circulation
    {
        return new Circulation(
            -$this->ledger->balance(Account::issuance(self::MINT), $this->system->currency),
            $this->ledger->balance(Account::redemption(self::SINK), $this->system->currency),
        );
    }

    /**
     * Sets the purses listed, 10 000 at most, against the circulation: when they are every purse of the game, a
     * balanced audit shows that no coin appeared or vanished. A purse listed twice is counted once.
     */
    public function audit(Holder ...$holders): Audit
    {
        if (\count($holders) > self::MAX_AUDITED) {
            throw InvalidLarpEconomy::because(\sprintf('An audit reads at most %d purses; %d are listed.', self::MAX_AUDITED, \count($holders)));
        }

        $purses = [];

        foreach ($holders as $holder) {
            $purses[$holder->toString()] = $this->balance($holder);
        }

        return new Audit($this->circulation(), $purses, array_sum($purses));
    }

    private function move(MovementKind $kind, Account $debit, Account $credit, int $amount, string $key, ?string $cause, bool $covered): CoinMovement
    {
        $movement = $this->movement($kind, $debit, $credit, $amount, $key, $cause);

        try {
            $recorded = $covered
                ? $this->ledger->appendCovered($movement, $this->clock->now())
                : $this->ledger->append($movement, $this->clock->now());
        } catch (InsufficientPoints $insufficient) {
            throw InsufficientCoins::in(Holder::fromAccount($debit)->toString(), $amount, $insufficient);
        } catch (MovementConflict $conflict) {
            throw CoinMovementConflict::on($key, $conflict);
        }

        return $this->moved($recorded);
    }

    private function movement(MovementKind $kind, Account $debit, Account $credit, int $amount, string $key, ?string $cause): Movement
    {
        if ('' === $key || \strlen($key) > self::MAX_KEY_LENGTH) {
            throw InvalidLarpEconomy::because(\sprintf('A key of coins is 1 to %d bytes; this one is %d.', self::MAX_KEY_LENGTH, \strlen($key)));
        }

        if (null !== $cause && ('' === $cause || \strlen($cause) > self::MAX_CAUSE_LENGTH || 1 === preg_match('/[\x00-\x1F\x7F]/', $cause))) {
            throw InvalidLarpEconomy::because(\sprintf('A cause is 1 to %d bytes without control characters.', self::MAX_CAUSE_LENGTH));
        }

        try {
            return new Movement(MovementKey::fromString(self::KEY_PREFIX.$key), $kind, $this->system->currency, $debit, $credit, $amount, $this->clock->now(), $cause);
        } catch (InvalidPoints $invalidPoints) {
            throw InvalidLarpEconomy::because($invalidPoints->getMessage(), $invalidPoints);
        }
    }

    private function moved(Recorded $recorded): CoinMovement
    {
        $movement = $recorded->entry->movement;
        $moved = new CoinMovement(self::callerKey($movement->key), $movement->debit->toString(), $movement->credit->toString(), $movement->amount, $recorded->entry->position, $recorded->entry->at, $recorded->new);

        if ($recorded->new) {
            $this->dispatcher->dispatch(new CoinsMoved($moved->key, $moved->from, $moved->to));
        }

        return $moved;
    }

    private static function callerKey(MovementKey $key): string
    {
        return str_starts_with($key->value, self::KEY_PREFIX) ? substr($key->value, \strlen(self::KEY_PREFIX)) : $key->value;
    }
}
