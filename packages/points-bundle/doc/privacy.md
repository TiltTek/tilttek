# Privacy

When `phil/privacy-bundle` is installed, the bundle registers `PointsPrivacy` as an exporter and an eraser, module
`tilttek_points`. A data subject `44` stands for the member `member:44`, or for the kind `privacy.member_kind` names.

- **The export** lists every movement of the member's account, in every currency, as plain values: position, key,
  kind, currency, debit, credit, amount, the moment it counts at, when it was written, its cause and the movement it
  undoes. It is read `batch_size` movements at a time.
- **The erasure** deletes the movements between the member and the ledger's own accounts, writes `erased:member` in
  place of the member in the transfers with other members — whose points do not change —, and drops the member's lock
  rows. A payout the member received from the hold of someone else is kept as a transfer is, without its cause. The
  report names `tilttek_points_movement` as deleted and its `debit`, `credit` and `cause` columns as redacted.

The member's activity is exported and erased by `tilttek/activity-bundle`'s own module. Build the movement keys from
identifiers that say nothing about the member: they stay in the other members' transfers.

## Holds damaged before 0.3.2

Before 0.3.2, erasing a member deleted the payouts they had received from holds, whose points came back to the hold. The
bundle does not repair them: the ledger alone cannot tell which holds paid. This query lists every hold with what was
settled, by a payout or a capture, and what was released:

```sql
SELECT h.movement_key, h.currency, h.debit AS payer, h.amount AS held,
       COALESCE(SUM(CASE WHEN m.kind = 'captured' THEN m.amount ELSE 0 END), 0) AS settled,
       COALESCE(SUM(CASE WHEN m.kind = 'released' THEN m.amount ELSE 0 END), 0) AS released
FROM tilttek_points_movement h
LEFT JOIN tilttek_points_movement m ON m.debit = h.credit AND m.currency = h.currency
WHERE h.kind = 'held'
GROUP BY h.movement_key, h.currency, h.debit, h.amount
ORDER BY h.movement_key;
```

Compare `settled` with what the application recorded for each challenge or bounty: a lower amount is a payout that was
deleted. The steps to correct the hold are in the
[erasure page of `tilttek/points`](https://github.com/tilttek/points/blob/main/doc/erasure.md).
