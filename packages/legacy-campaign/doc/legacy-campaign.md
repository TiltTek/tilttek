# Legacy campaigns

## Elements

An `Element` is something a legacy campaign changes for good: a city, a character class, a rule, an item, a region of
the map. Its kind is a slug the campaign chooses, translated by the application. It starts in its box, locked, or in
play from the first session, with `unlockedFromStart`.

`LegacyCampaign::addElement()` keeps a new element. Elements may be added once play has begun, as an expansion; none is
ever erased, since the journal names them.

| Change | Allowed when | Becomes |
|---|---|---|
| `unlock()` | The element is locked. | Unlocked, and seen by the table. |
| `destroy()` | The element is not destroyed yet: in play, or still in its box. | Destroyed, for good. |
| `mark()` | The element is in play. | Carries one more sticker. |

## Stickers

A `Sticker` is a permanent mark, as a sticker on a board: a slug — `scarred`, `fortified`, `cursed` — and the text the
table writes on it, if any. It never comes off, not even when its element is destroyed. An element carries 32 at most,
the same slug as many times as the story puts it on.

## Envelopes and their conditions

An `Envelope` is sealed with a label, what the players read on the outside, a condition, and what it holds: a text, line
feeds allowed, a browser's `"\r\n"` kept as `"\n"`, and the elements it unlocks. Every element it names, in its
condition or its content, belongs to its campaign.

A `Condition` is data, not code, so that a store keeps it and an export carries it: `json_encode()` writes it, and
`Condition::fromArray()` reads it back once decoded.

| Condition | Met when |
|---|---|
| `Condition::unlocked('vault')` | The element has been unlocked, even if it was destroyed since. |
| `Condition::destroyed('city')` | The element is destroyed. |
| `Condition::marked('king', 'scarred')` | The element carries a sticker of the slug. |
| `Condition::week(12)` | The calendar of the campaign has reached week 12, and ever after. |
| `Condition::allOf(...)`, `Condition::anyOf(...)` | All, or any, of 1 to 8 conditions, nested 3 deep at most. |
| `Condition::manual()` | Never by itself: the game master opens it, with `open()`. It stands alone, never inside another. |

After each change, the service opens every envelope whose condition is met, in the order the envelopes were sealed,
and unlocks what each holds; an opening that meets another condition opens that envelope too. What is already in play
or destroyed is left as it is. The change and everything that followed from it are appended at once: a journal never
holds a change without its consequences.

An envelope sealed on a condition already met opens at the next change, or by hand with `open()`. `open()` never opens
an envelope whose condition is not met: the box keeps its secrets until the story earns them.

## The calendar

A campaign may count its weeks. `startNextWeek()` starts the next one, week 1 at the first call, and opens every
envelope whose condition that week meets:

```php
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Occasion;

$campaign->addEnvelope(new Envelope('thaw', 'campaign-7', 'Open in week 2', Condition::week(2), 'The pass is clear.'));

$campaign->startNextWeek('campaign-7', new Occasion($now, 'member-gm', 'session-9'));
$campaign->startNextWeek('campaign-7', new Occasion($now, 'member-gm', 'session-9'));
// week 2 started, the envelope opened: two lines of the journal

$week = $campaign->state('campaign-7')->week(); // 2
```

The calendar moves one week at a time, never back and never by a jump, so no envelope is passed over; it holds 1,000
weeks at most. A week is a week of the story, not of the clock: nothing starts it but the application. The campaign
needs an element or an envelope first, so that a mistyped identifier begins no journal. A campaign that does not count
its weeks stays at week 0.

An envelope sealed on a week already reached follows the same rule as any condition already met. Combined with others,
a week says "from week 12 on, once the vault is found": `Condition::allOf(Condition::week(12), Condition::unlocked('vault'))`.

## The journal

Each change is a `PermanentChange`: its sequence, from 1 without gaps; its `ChangeKind`; its subject, the element
changed, the envelope opened, or the campaign itself when a week starts; its `Occasion` — date, member, session and note
—; its sticker, for a mark; its week, when one starts; and its cause, the change it follows from. The changes an
envelope brings share the date, member and session of the change that opened it, without its note.

Nothing in the journal is ever undone or erased. A mistake is answered by another change. A change is dated at or
after the last one, and `Contract\LegacyCampaignStoreInterface::append()` refuses a batch that does not follow the last
change kept: two writers never number the same line.

The library has no clock. A change dated in 2062 by mistake is kept for good, and every later one must be dated after it:
the application refuses a date in the future before it calls the service.

The journal keeps the identifier of the member who wrote each line, and its note, for good, and the library erases
neither. Give `Occasion` an identifier that says nothing by itself, so that the application can erase the person behind
it, and keep personal details out of the notes.

A table sometimes skips a step and does it later. The change is then caught up: dated when the table does it, and given
the session it was due in, which must not be the one it happens in:

```php
$campaign->unlock('old-tomb', new Occasion($now, 'member-gm', 'session-9', 'We forgot it.', dueSession: 'session-7'));
```

`isCatchUp()` tells such an occasion apart. The journal keeps its order: nothing is slipped in between two older lines,
and what follows from the change names it as its cause, without repeating the session it was due in. The library does
not know the sessions of the application, and does not check that this one exists or came before.

`CampaignState::replay()` reads what the campaign has become from its elements and its journal; `LegacyCampaign::state()`
does it for one campaign. The state is never kept apart from the journal, so the journal stays the one record.

## Perspectives

The game master sees everything. The players see:

- the elements the table has seen in play — unlocked now, or unlocked before they were destroyed; an element destroyed
  in its box never shows;
- every envelope's label, and, once it is open, its content and the elements it unlocked that they have seen; never
  its condition, which would name what is still in the box;
- the week of the calendar, and the lines of the journal that start one;
- the lines of the journal that open an envelope or change an element they have seen, with their notes: a note is for the
  whole table, never for a secret.

Each line keeps its own number and its cause for them too. A gap in the numbers tells the players that something
happened in the box, never what.

## The sheet and the export

`LegacyCampaign::sheet()` gives the campaign at a glance for one perspective: each element with its status and its
stickers, each envelope as the perspective sees it, the number of journal lines it may read, the date of the last and
the week of the calendar. `withStatus()`, `opened()` and `sealed()` sort it; `json_encode()` writes it.

`LegacyCampaign::export()` gives the sheet and the journal of one perspective, with the format
`tilttek.legacy-campaign/1`, ready for `json_encode()`: a copy to keep, or to hand to the players. The export of the
game master holds every secret of the box and the identifier of every member who wrote a line; dates are kept to the
millisecond.

## Bringing a campaign back

The export of the game master is a whole copy. `CampaignExport::read()` reads it once decoded, and
`LegacyCampaign::restore()` keeps it where nothing of the campaign is left, after a loss or on another site:

```php
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Exception\LegacyCampaignExceptionInterface;
use Tilttek\LegacyCampaign\Perspective;

$json = json_encode($campaign->export('campaign-7', Perspective::GameMaster), \JSON_THROW_ON_ERROR);

try {
    $export = CampaignExport::read(json_decode($json, true, flags: \JSON_THROW_ON_ERROR));
    $state = $elsewhere->restore($export);
} catch (\JsonException|LegacyCampaignExceptionInterface $exception) {
    // the file is not one of ours, or the campaign is still there
}
```

`read()` believes the file about nothing. It checks each value and each bound, then replays the journal line by line
under the rules of the game: an element unlocked twice, an envelope opened before its condition was met, a line missing
or a sheet that does not stand where the journal leads is refused. It cannot tell a story that was never played from one
that was: a campaign rewritten with care by who holds the file still reads. It refuses the export of the players, which
leaves out what they have not seen.

`restore()` never merges: it refuses a campaign that holds an element, an envelope or a change already, and an
identifier another campaign uses. Everything is kept, or nothing.

The application decides who may restore, limits the size of the file it takes before `json_decode()`, and checks that
the `campaign` of the export is the one it expects.
