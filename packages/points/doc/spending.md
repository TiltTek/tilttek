# Spending and giving

Each operation takes the key the application gives it; the same call made twice moves the points once.

## Grants and revocations

```php
$points->grant($member, 100, 'contest:2026-spring:44', source: 'contest:2026-spring');
$points->revoke($member, 20, 'fix:2026-11-07:44');
```

A grant issues points from a source's issuance account — `manual` by default —; a revocation takes them back to it. A
revocation is a correction, not an exchange: it is written as it is, even when the balance falls below zero.

### A prize whose winner changed

A tournament corrected after its prizes were given has a new podium, and the new winner's grant takes nothing back from
the former one: both hold the prize. Name the podium in the key, tell the organiser who was displaced, and revoke only
once they decide:

```php
$points->grant($winner, 100, 'prize:'.$event->key().':1', source: 'cup');            // the same podium gives it once
$points->revoke($formerWinner, 100, 'prize-taken-back:'.$correction, source: 'cup');  // the organiser's decision
```

Points already spent leave the former winner in debt, as any revocation does. To avoid it, `hold()` the prize or grant it
only once the result is final.

## Resets

```php
$points->reset($member, 'reset:2026-12-11:44');            // the default currency
$points->reset($member, 'reset:2026-12-11:45', 'stars');
```

A reset brings the available balance back to zero, at the member's request — a new start, a personal season —,
without erasing anything: one movement of the kind `Reset` takes what is left back to the `reset` issuance account,
or clears a debt from it. The credits due expire first; the points held stay with their hold, and come back when it is
released. The same key returns the same entry; a reset of a balance already at zero writes nothing and returns null.
A rebuild keeps the reset as it was written, like every movement the application decides.

## Spendings and refunds

```php
$points->spend($member, 300, 'order:2026-0193:redeem', 'order:2026-0193');
$points->refund('order:2026-0193:redeem');
```

A spending moves points to a redemption account named by what they pay for. **It never makes a balance negative**: the
member's credits due to expire are expired first, then the balance is checked and the movement written as one step
that another process cannot slip between; a balance that does not cover the amount raises `InsufficientPoints`.

A refund gives back the points of a spending, once, as a new credit whose lifetime starts at the refund.

## Holds

```php
$points->hold($member, 50, 'challenge:12:prize');           // available 120 → 70, held 50, total 120
$points->payOut('challenge:12:prize', $winner, 30, 'challenge:12:prize:winner');
$points->release('challenge:12:prize');                     // the 20 left go back to the member
// or, for a reward delivered:
$points->capture('reservation:7', 'reward:12');
```

A hold sets points aside — a reservation that waits for its delivery, a prize or a bounty in escrow — until it is
settled. It is checked like a spending, and the points leave the **available balance**, `balance()`, which every
spending, transfer and hold is checked against; they stay in the **total balance**, `total()`, and `held()` counts them.

The hold is settled by later movements, the first one never rewritten:

- `capture()` spends what is left of it on a redemption account;
- `payOut()` pays part of it to a member, under a key of its own, refused with `InsufficientPoints` beyond what is left;
- `release()` gives what is left back to the member, into the lots it was taken from: points released keep the
  lifetime of their credits, so a hold never renews them.

`heldUnder()` reads what is left of a hold. Capturing or releasing again returns the same entry, and null once nothing
is left. A key that names no hold raises `UnknownMovement`. A hold has no end of its own: the application releases it
when its reservation or its challenge ends.

## Transfers

```php
$points->transfer($giver, $receiver, 10, 'gift:2026-11-07:44:12');
```

A transfer from one member to another, when the application allows it, is checked like a spending. The library does
not decide who may give to whom, nor how much: the application does, before calling it.

## Currencies

Every operation takes a currency's code, the default one when none is named; an unknown code raises
`UnknownCurrency`. Points of one currency never become points of another.
