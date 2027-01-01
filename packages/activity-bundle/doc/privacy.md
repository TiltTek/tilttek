# Privacy

When `phil/privacy-bundle` is installed, `ActivityPrivacy` is registered as its exporter and its eraser, module
`tilttek_activity`. The data subject is a member: the subject `44` is the reference `member:44`, the kind coming from
`tilttek_activity.privacy.member_kind`.

- **The export** lists every entry of the member's gestures — position, kind, when it was written, and the activity:
  key, verb, moment, object, quantity, context —, read in batches of `batch_size`. A member with no activity exports
  nothing. The export does not wait for a missing position: it holds every entry committed when it runs. A gesture whose
  transaction is still open is not in it.
- **The erasure** deletes the entries of the member's gestures and forgets the member as the object of other members'
  gestures, which stay. Its report names `tilttek_activity_entry` (deleted) and `tilttek_activity_entry.object`
  (redacted). It can run again on an erased member.

What other packages derived from the activity — points, badges, progress — is erased by their own erasers.

Erase the journal first, then what was derived from it. While an erasure has not finished, do not catch up or rebuild a
projection: the journal would give the member's data back. If that happened, erase the member again in every package.

The erasure forgets the idempotency keys too. A gesture still waiting in a queue, or kept offline by a client, would be
recorded as new. Before erasing, cancel what waits for the member; and check that the member still exists before calling
`Journal::record()`.

A gesture whose object was the erased member stays recorded without it. Sent again with that object, it always raises
`IdempotencyConflict`: drop the message, do not retry it.
