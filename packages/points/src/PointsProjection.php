<?php

declare(strict_types=1);

namespace Tilttek\Points;

use DateInterval;
use DateTimeImmutable;
use Override;
use Psr\Clock\ClockInterface;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Projection\Projection;
use Tilttek\Points\Ledger\Ledger;
use Tilttek\Points\Rule\Cap;
use Tilttek\Points\Rule\EarningRule;
use Tilttek\Points\Rule\Rules;

/**
 * The projection that turns the members' activity into points: each recorded activity a rule rewards earns its
 * points, issued from the rule's account, up to the rule's cap in the activity's period — or loses them to that
 * account, when the rule deducts —; each cancellation reverses what the activity earned or lost. The movements are
 * keyed by the rule and the activity's idempotency key, so an entry handed twice earns once.
 *
 * The moment of an activity is the one its author declared, which a client may set back to a day whose cap it did not
 * use. A capped rule therefore gives nothing for an activity the journal wrote more than `$lateness` after the end of
 * the period it is dated in: a period over stays closed, and only the uncapped rules reward a late gesture. A
 * deduction, which no member gains by, still takes its points.
 *
 * When a rule changes, `Projector::rebuild()` forgets the derived movements of the period — earned, reversed, expired
 * — and replays its activity under the new rules: the journal, never rewritten, is what the points are recomputed
 * from. The movements the application decided — spendings, transfers, grants — are kept as they are.
 */
final readonly class PointsProjection implements Projection
{
    public const string NAME = 'points';

    /**
     * How long after the end of its cap's period an activity may be written and still count in it, by default, as an
     * ISO 8601 duration: the same leeway the journal gives a moment ahead of its clock.
     */
    public const string DEFAULT_LATENESS = 'PT5M';

    public function __construct(
        private Ledger $ledger,
        private Currencies $currencies,
        private Rules $rules,
        private ClockInterface $clock,
        private string $name = self::NAME,
        private DateInterval $lateness = new DateInterval(self::DEFAULT_LATENESS),
    ) {
        foreach ($rules->all() as $rule) {
            $currencies->get($rule->currency);
        }
    }

    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    #[Override]
    public function filter(): Filter
    {
        return Filter::all()->verbs(...$this->rules->patterns());
    }

    #[Override]
    public function apply(Entry $entry): void
    {
        if ($entry->isCancellation()) {
            $this->reverse($entry);

            return;
        }

        foreach ($this->rules->matching($entry->activity) as $rule) {
            $this->earn($rule, $entry);
        }
    }

    #[Override]
    public function reset(?DateTimeImmutable $since): void
    {
        $this->ledger->forgetDerived($since);
    }

    private function earn(EarningRule $rule, Entry $entry): void
    {
        $activity = $entry->activity;
        $key = MovementKey::derived($rule->deducts ? 'deduct' : 'earn', $rule->name.':'.$activity->key->value);

        if ($this->ledger->find($key) instanceof LedgerEntry) {
            return;
        }

        $currency = $this->currencies->get($rule->currency)->code;
        $member = Account::member($activity->member);
        $issuance = Account::issuance($rule->name);
        [$from, $to] = $rule->deducts ? [$member, $issuance] : [$issuance, $member];
        $amount = $rule->pointsFor($activity);

        if ($rule->cap instanceof Cap) {
            [$since, $until] = $rule->cap->period->bounds($activity->occurredAt, $this->rules->timezone);

            if (!$rule->deducts && $until instanceof DateTimeImmutable && $entry->at >= $until->add($this->lateness)) {
                return;
            }

            $amount = min($amount, $rule->cap->amount - $this->ledger->net($to, $from, $currency, $since, $until));
        }

        if ($amount < 1) {
            return;
        }

        // A deduction is recorded as it is, like a cancellation: it may leave the balance below zero.
        $this->ledger->append(new Movement($key, $rule->deducts ? MovementKind::Deducted : MovementKind::Earned, $currency, $from, $to, $amount, $activity->occurredAt, $activity->key->value), $this->clock->now());
    }

    private function reverse(Entry $entry): void
    {
        foreach ($this->ledger->causedBy($entry->activity->key->value) as $earned) {
            $movement = $earned->movement;

            if (MovementKind::Earned !== $movement->kind && MovementKind::Deducted !== $movement->kind) {
                continue;
            }

            $this->ledger->append(new Movement(
                MovementKey::derived('reverse', $movement->key->value),
                MovementKind::Reversed,
                $movement->currency,
                $movement->credit,
                $movement->debit,
                $movement->amount,
                $movement->occurredAt,
                $movement->cause,
                $movement->key,
            ), $this->clock->now());
        }
    }
}
