# The handbook

## Sections

A `Section` is one piece of the handbook, of one `SectionKind`:

| Kind | Where the application takes it from |
|---|---|
| `HouseRules` | A house rule of the table, as tilttek/table-rules keeps it. |
| `Setting` | A page of the setting revealed to the players, as tilttek/campaign-wiki keeps it. |
| `CharacterOptions` | What a player may pick when making a character. |
| `SafetyTools` | A safety tool the table chose, as tilttek/table-safety keeps it. |

The library depends on none of these packages: the application reads them and builds the sections. A section has a
key, the same from one edition to the next so that a revised section is told from a new one; a title on one line, up
to 200 bytes; and a body of up to 20,000 bytes, kept as given, its line endings turned into line feeds. Rendering the
body, as Markdown or otherwise, is the application's.

Neither the title nor the body takes a control character, line feeds and tabs of the body aside, nor a bidirectional
embedding, override or isolate (U+202A to U+202E, U+2066 to U+2069): they reorder what a player reads without showing
themselves.

```php
new Section('rest', SectionKind::HouseRules, 'Resting', "A long rest takes a week in town.\nShort rests are free.", Audience::everyone());
```

## Audiences

An `Audience` says who among the players reads a section:

- `Audience::gameMaster()`: none of them. It is the audience of a section that names none, so that a page put in the
  handbook is never shown to the players by mistake.
- `Audience::everyone()`: every player of the campaign.
- `Audience::players(['ana', 'bob'])`: the players named, 1 to 100, each once.

The game master reads every section through `edition()`; the library does not know who the game master is, and the
application checks who may publish and who may read the full edition.

## Attributions

A section whose text comes from another work — a system reference document, a supplement under an open licence —
carries an `Attribution`: the work and its authors as the licence asks them credited, up to 500 bytes, and the name
or SPDX identifier of the licence, up to 100 bytes. `PlayerView::attributions()` lists those of the sections a player
reads, each once, for the credits page of their handbook.

```php
new Section('elf', SectionKind::CharacterOptions, 'Elves', $text, Audience::everyone(), new Attribution('System Reference Document 5.1, Wizards of the Coast', 'CC-BY-4.0'));
```

## Editions

`publish()` keeps an `Edition`: the campaign, its number, its sections in reading order (1 to 200, each key once),
who published it, when, and a note of up to 2,000 bytes for the game master's own use, never shown to the players.

```php
$edition = $handbook->publish('campaign-1', $sections, 'gm', $clock->now(), 'After session 12');
```

The first edition is number 1, each next one the number after the latest. An edition is refused when its sections
are the same as the edition in force's, in the same order and read by the same players (`HandbookConflict`), or when
it is dated before it (`InvalidHandbook`). Published editions never change; a handbook keeps 10,000 of them.

`edition($campaign)` gives the latest edition, `edition($campaign, $number)` an earlier one, hidden sections
included: never show it to a player.

## What a player reads

`readFor($campaign, $player)` gives a `PlayerView` of the latest edition, or of the one numbered: only the sections
whose audience includes the player, in reading order, with the edition's number and date. It is what the
application renders as a page, or passes to phil/paged-media for a PDF. Reading does not mark the edition read: the
application calls `markRead($campaign, $player, $number)` once the player has seen it. Marking an older edition read
again leaves the last read as it is.

## A link to one section

`sectionFor($campaign, $player, $key)` gives one section of the latest edition, or of the one numbered, for a link that
leads a player straight to a rule. The application puts the campaign and the key of the section in the address, never
the player: it takes the player from the session of whoever follows the link.

```php
$section = $handbook->sectionFor('campaign-1', $player, 'rest');
```

The audience is checked each time the link is followed: a link kept, or passed on to another player, shows nothing they
may not read. A section hidden from the player and a section that does not exist get the same
`Exception\HandbookNotFound`; the application answers both with the same page, so that a link never tells that a hidden
section exists.

## What changed

`changesFor($campaign, $player)` compares what the player reads in the last edition they read with what they read in
the latest, and gives `Changes`: the edition compared from (`$since`, null for a player who has read none), the latest
(`$edition`) and a list of `Change`:

| `ChangeKind` | The section |
|---|---|
| `Added` | is new, or newly shown to the player |
| `Revised` | has a new kind, title, body or attribution |
| `Removed` | is gone, or no longer shown to the player |

The added and revised sections come in reading order, then the removed ones; a change names the section's key and
its title, the one the player read last for a removed section. A section that only moved, or whose audience changed
without changing what the player reads, is not a change. A section hidden from the player in both editions never
shows, even when it changed. `changesFor($campaign, $player, $since)` compares from another edition.

## Forgetting a player

`forget($campaign, $player)` forgets the last edition the player read, when they leave the campaign or ask for their
data to be erased. The editions name players only in the audiences the game master wrote, and in who published them.
