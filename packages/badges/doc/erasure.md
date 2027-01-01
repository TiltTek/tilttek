# Erasure

`Badges::erase($member)` removes everything the library keeps about the member and returns an `Erasure`:

| Field | What was removed |
|---|---|
| `awards` | Their awards, by hand or earned |
| `contributions` | What their activity brought to the badges' criteria |
| `grants` | The consents they gave other applications |
| `profile` | Whether a profile — the badges shown, the showcase, the title — was removed |

The consents and the profile go first, so that an erasure stopped halfway leaves nothing open. Call it again to finish.

The requests and nominations the member made or received are erased by `Claims::erase()`, called with it. A
claim the member reviewed stays with its candidate: the reviewer becomes `erased:member`, and the answer is kept.

`Badges::contributions($member)` reads what the erasure removes of their progress, for an export.

The member's activity itself is `tilttek/activity`'s, erased by its journal. A credential the application issued for
a badge is the member's: it stays verifiable where they keep it.
