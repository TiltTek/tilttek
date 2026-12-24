# Erasure

```php
$erasure = $points->erase($member);
$erasure->deleted;   // movements between the member and the ledger's own accounts
$erasure->detached;  // transfers with other members and payouts from their holds, kept
```

Erasing a member deletes every movement between the member's account and the ledger's own accounts — earnings,
grants, spendings, expiries. A transfer between the member and another member is kept, with `erased:member` written
in place of the erased member: the other member's points do not change.

A payout the member received from the [hold](spending.md#holds) of someone else is kept the same way, without its cause:
the hold has paid these points, and deleting the payout would give them back to it. Everything between the member and
their own holds is deleted: the holds, what was released, and what they paid to the member themselves.

The keys of the movements stay as the application built them. Build them from identifiers that say nothing about the
member — an order number, a game number — rather than from a name or an e-mail address.

## Holds damaged before 0.4.2

Before 0.4.2, erasing a member deleted the payouts they had received from holds. The points paid came back to the hold,
and `release()` may have given them to the payer since. The ledger cannot tell such a hold from one that never paid, and
repairs nothing by itself: check each hold that paid a member erased since, against the application's own record of the
challenge or the bounty.

1. Read what is left of the hold with `heldUnder()`, and compare it with the amount held less the payouts the
   application recorded. What is left beyond that is the missing payout.
2. If the hold is not released, write the missing payout again to a reference that stands for no one, before any
   release:

   ```php
   $nobody = ResourceReference::of('system', 'erased-payouts');
   $points->payOut('bounty:3', $nobody, 20, 'repair:bounty:3');
   ```

3. If the hold was released, the payer received the missing points too. `revoke()` takes them back, even below zero:
   whether to do so is the application's decision.

## The journal of activity

The journal of activity is erased by `tilttek/activity`; the points derived from it are erased here. A Symfony
application gets both from their bundles' modules for `phil/privacy-bundle`.
