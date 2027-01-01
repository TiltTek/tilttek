# Erasure

```php
$erasure = $journal->erase(ResourceReference::of('member', '44'));
$erasure->deleted;   // entries of the member's own gestures, recorded or cancelled
$erasure->detached;  // entries of other members' gestures whose object was this member
```

Erasing a member deletes every entry of their gestures, and forgets them as the **object** of other members'
gestures — a thank-you given to them, a duel fought against them —: those entries stay, with no object, since they are
the other members' activity and their rewards come from it.

What a package derived from the member's activity — points, badges, progress — is erased by that package; the
journal only answers for itself. Positions are never given again after an erasure, so a projection's checkpoint stays
valid.

Erase the journal first, then what was derived from it. While an erasure has not finished, do not catch up or rebuild a
projection: the journal would give the member's data back. If that happened, erase the member again in every package.

The erasure forgets the idempotency keys too. A gesture still waiting in a queue, or kept offline by a client, would be
recorded as new. Before erasing, cancel what waits for the member; and check that the member still exists before calling
`Journal::record()`.

A gesture whose object was the erased member stays recorded without it. Sent again with that object, it always raises
`IdempotencyConflict`: drop the message, do not retry it.

`tilttek/activity-bundle` answers the export and erasure requests of `phil/privacy-bundle` with this method.
