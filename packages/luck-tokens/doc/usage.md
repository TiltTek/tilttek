# Usage

## The kinds of tokens

A table's `TableRules` list the kinds of tokens it hands out, 16 at most, and its game masters, 16 at most. A
`TokenKind` has:

| Field | Meaning | Default |
|---|---|---|
| `key`, `name` | The key, 1 to 64 characters among `a-z`, `0-9` and inner `-`, and the name shown | — |
| `cap` | How many a holder keeps at most, 1 to 1 000 | — |
| `scope` | `character` or `player`: whose tokens they are, and so what the cap counts | `character` |
| `refresh`, `refresh_to` | `never`, or `each-session` up to `refresh_to`, 1 to the cap | `never`, 0 |
| `carry_over` | How many a holder keeps from one session to the next, 0 to the cap, or null for all | null |
| `grants` | `game-masters` or `anyone` | `game-masters` |
| `transferable` | Whether they pass from one holder to another | false |
| `evolving_luck` | The rule by which a roll gives or takes these tokens, see [Luck that evolves](#luck-that-evolves) | null |

Some tables, written as `TableRules::fromJson()` reads them:

```json
{
    "kinds": [
        {"key": "inspiration", "name": "Inspiration", "cap": 1, "transferable": true},
        {"key": "bennies", "name": "Bennies", "cap": 5, "scope": "player", "refresh": "each-session",
         "refresh_to": 3, "carry_over": 0, "grants": "anyone", "transferable": true},
        {"key": "fate", "name": "Fate points", "cap": 10, "refresh": "each-session", "refresh_to": 3}
    ],
    "game_masters": ["member:7"]
}
```

Inspiration is kept and never comes back on its own; three bennies come back each session and none is kept; fate
points come back up to three, and those above are kept. `fromJson()` refuses, with `InvalidTokenRule`, a field it does
not know, a value of the wrong type, two kinds of the same key, a refresh amount on a kind never refreshed, and a text
over 64 KiB or deeper than 6 levels.

## Granting, spending, passing

```php
$tokens->grant($table, 'fate', $ana, 2, $gm, 'op-1', 'A clever plan');
$tokens->spend($table, 'fate', $ana, 1, $ana, 'op-2', 'Reroll');
$tokens->transfer($table, 'bennies', $ana, $bo, 1, $ana, 'op-3');
```

| Operation | Who may | Refused when |
|---|---|---|
| `grant()` | A game master; anyone for a kind granted by `anyone` | The holder would go over the cap |
| `spend()` | A game master, or an actor who controls the holder | The holder has fewer tokens |
| `transfer()` | A game master, or an actor who controls the giver | The kind is not transferable, the giver has fewer, the receiver would go over the cap, or both are the same |

An amount is 1 to the cap of its kind. A reason, if given, is 1 to 280 characters without control characters. Each
operation returns a `Receipt`: the entries it wrote, the balance it left its first holder, and `replayed` when it had
been done already.

## Replacing a character

When a player changes characters, a game master moves everything the old one holds to the new one, in one operation:

```php
$preview = $tokens->previewReplacement($table, $old, $new);

foreach ($preview->kinds as $kind) {
    // $kind->kind, how many move ($kind->amount), and what the new one has before and after ($kind->before, $kind->after)
}

if ($preview->isPossible()) {
    $tokens->replaceHolder($table, $old, $new, $gm, 'op-5', 'Old fell in the pit');
}
```

Every kind of the rules moves, transferable or not, all of them or none: when one kind would take the new character over
its cap, `fits()` is false for it and the replacement is refused; spend some or raise the cap first. Tokens held above a
cap lowered since move as they are. The balances are read again when the replacement is written, so the preview is what
would happen at that moment.

Only a game master replaces a holder. The old character is left at zero and is no longer among the holders a session
refreshes, unless a game master gives it tokens again or names it at the start of the session. A replacement of a holder
the ledger does not name, or replaced already, is refused. The tokens of a kind taken out of the rules stay where they
are.

## Luck that evolves

A kind with `evolving_luck` moves with the rolls of its holders: a high roll leaves more luck for the next ones, a low
one less — or the reverse, for a table that consoles bad rolls.

```json
{"key": "luck", "name": "Luck", "cap": 10,
 "evolving_luck": {"rule": "thirds", "low_to": 33, "high_from": 67, "low": -1, "middle": 0, "high": 1}}
```

| Field | Meaning | Default |
|---|---|---|
| `rule` | The name of the rule, kept in the ledger, with the characters of a key | — |
| `low_to` | The percentage of the range up to which a result is low, 0 to 99 | 33 |
| `high_from` | The percentage from which a result is high, above `low_to` and up to 100 | 67 |
| `low`, `middle`, `high` | The tokens each zone gives, or takes under zero, 100 at most | -1, 0, 1 |

```php
use Tilttek\LuckTokens\Luck\Roll;

$receipt = $tokens->adjust($table, 'luck', $ana, new Roll(result: 18, lowest: 1, highest: 20), $gm, 'op-4');

$entry = $receipt->entries[0];
$entry->change;          // 1, or 0 when Ana had 10 already
$entry->luck->zone;      // LuckZone::High
$entry->luck->rule;      // 'thirds'
$entry->luck->asked;     // 1
```

The percentages measure the way from the lowest to the highest result, not the odds: on 2d6, the middle zone comes up
more often than the two others. The change stops at zero and at the cap, and the entry is written even when nothing
changes: `asked` beside `change` tells a holder why a good roll gave nothing. Since the entry keeps the rule, the zone
and the roll, a rule changed later rewrites nothing.

A roll can give tokens, so it is counted by whoever may grant them: a game master, or, for a kind granted by `anyone`,
an actor who controls the holder. The library does not roll: the application gives it a roll it made itself, from
`tilttek/dice` for example, never a number a browser sends.

## The identifier of an operation

The caller names each operation, 1 to 64 characters among letters, digits, `.`, `_`, `:` and `-` — a ULID made when
the form is drawn, for instance. The same identifier with the same values gives back what the operation wrote, writes
nothing more and dispatches nothing; with other values it is refused with `TokenRefused`. A spending sent again after
the tokens ran out is still a replay, not a refusal.

## Sessions

```php
$tokens->startSession($table, 'session-14', [$newPlayer], $gm, 'op-9');
```

A game master starts a session once. For each kind and each holder — those the ledger names, and those given, who
join the table —, the holder keeps what they hold, or at most the carry-over, then a kind refreshed each session brings
them up to its refresh amount. A holder whose tokens do not change gets no entry; the start itself is always written.
The same session started by another operation is refused.

## Reading the ledger

```php
$tokens->balance($table, 'fate', $ana);    // 1
$tokens->balances($table);                 // every holder and kind the ledger names, zero included
$tokens->log($table);                      // every entry, by position
$tokens->log($table, $ana);                // the entries of one holder
```

A `LedgerEntry` gives its position, the operation that wrote it, its `EntryType`, the kind and the holder, the change
and the balance it left, the actor, the time in UTC, the reason and the session. `toArray()` writes it for the audit
page or the storage, and `fromArray()` reads it back.

## Erasing a member

```php
$erased = $tokens->eraseHolder(ResourceReference::of('member', '8'));   // HolderErased, or null
```

When a member leaves, their reference gives way to a pseudonym in every entry of every ledger, as holder and as actor:
`erased:` and 32 random hexadecimal digits, drawn for this erasure alone, so that two erased members are never told
apart from one another nor joined back to their account. The positions, the changes, the balances and the order stay:
the audit of the other holders still adds up, and the tokens the member held stay with the pseudonym. It is the one
rewriting of a ledger that otherwise only grows.

An erasure sent again finds no entry naming the member, writes nothing, dispatches nothing and returns null. Otherwise
`HolderErased` is dispatched, with the pseudonym and the number of entries rewritten, and returned; it names neither the
member nor a table. An operation of the member sent again after the erasure no longer matches what was written, and is
refused as an identifier reused.

The reason of an entry the member holds is cleared: it was written about them, and the audit of the balances needs only
the changes. The reason of an entry the member wrote for another holder stays, since it is about that holder: an
application that lets players type reasons keeps names out of them, or offers reasons from a list. The game masters
named in the rules of a table are the application's to change.

## Concurrent operations

The library reads the last position of the ledger, checks the operation against the balances, and appends its entries
right after that position. A store that finds another entry there refuses the append with `LedgerConflict`; the
library then reads again — the operation done meanwhile under the same identifier is a replay — and checks again,
three times in all, before the conflict reaches the caller, who may retry later. A ledger takes 100 000 entries at most:
an operation that would go past them is refused at the first entry beyond, before it builds the others — a session
started for many holders included.
