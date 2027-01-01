# Play by post

## Games and players

A `Game` has one game master, who runs it and plays no character in it. It announces its pace, `paceHours`, the time a
player takes to answer: 24 for a post a day, up to 720. It also sets `archiveAfterDays`, how long a scene stays open
after its last activity, and `linksAllowed`, false to refuse every post that carries a web address.

The game master seats each `Player` with the character they play: the identifier of the character's sheet, kept on
each of their posts in character, and its name, which signs them. A game seats 50 players, each member and each
character once. `unseat()` takes a player away once they are out of every open scene; their posts stay in the threads,
and they no longer read nor write any scene, even one archived that still names them.

## Scenes

The game master opens a `Scene` with the players it concerns; only the game master and those participants, while
seated at the game, read it and post in it. `invite()` and `uninvite()` change the participants while the scene is
open. A player taken out of a scene no longer reads it, nor edits their posts in it. A scene holds 20 participants and
10,000 posts.

`scenes()` gives the game master every scene as kept. A player gets the scenes they take part in as they read them:
the count of posts is that of their thread, the last activity is the last post they read or the last reopening, and
the revision is 0. A whisper they do not read moves none of them. `scene()` gives the scene as kept, for the game
master and the application.

| Mode | Who posts in character |
|---|---|
| `TurnMode::Free` | Any participant, at any time. |
| `TurnMode::Ordered` | The participant whose turn it is, in the order they were invited; the turn then passes to the next one. |

The game master posts at any time in either mode, and posts out of character and whispers wait for no turn.

### Where the story stands

`summarize()` writes the summary of a scene, `Scene::$summary`, in place of the last one: a few lines, 2,000 bytes at
most, for a player who comes back after weeks and would otherwise read the whole thread again. The game master alone
writes it, at any time, even in an archived scene; an empty text takes it away. A new scene may open with one.

Everyone in the scene reads it, so it says nothing of a whisper. It is no post: it moves neither the turn, nor the last
activity, nor the count of posts. A game that takes no link takes none in a summary either.

## Posts and who reads them

| Kind | Speaks as | Read by |
|---|---|---|
| `PostKind::InCharacter` | The author's character; for the game master, the non-player character named by `npc`. | Everyone in the scene. |
| `PostKind::Emote` | The same, for what the character does. | Everyone in the scene. |
| `PostKind::OutOfCharacter` | The member, as table talk. | Everyone in the scene. |
| `PostKind::Whisper` | The member, to the recipients they name among the scene. | The author, the recipients and the game master. |

Posts are numbered from 1 in each scene, and dated in order: a post never comes before the last activity of its
scene. A post sent `silent` asks the application to notify nobody. `thread()` gives the posts as a member reads them.

The author, still in the scene, edits the body of a post, which keeps the time of the edit. The game master hides a post
with its reason: the players no longer read it, the game master still does. A hidden post is not edited.

## Dice

Each `[roll]...[/roll]` of a body, the tag forum games use, holds an expression of tilttek/dice: `1d20+5`, `4d6kh3`,
`8d10c[>=6]`. The service rolls it when the post is sent, with the `Random\Randomizer` it was given, and keeps a `Roll`
with the expression as written, its canonical form, what each instruction gave and every die. An expression that does
not parse refuses the post. A post rolls 20 expressions at most. Its body is bounded to 20,000 bytes before any dice
are read, and the reading stops at the 21st expression.

A post that rolled dice is never edited, and an edit that writes `[roll]` is refused: the dice stay as they fell,
under the words they were rolled with. To say more, post again.

## Turns, pace and absences

`turn()` tells, in an open scene played in order, whose turn it is, since when, and by when the table expects their
post: the start of the turn plus the pace of the game. A participant away on a declared `Absence` is passed over, and
the turn goes to the next one present, from the same start. The game master passes a late player's turn on with
`skipTurn()`.

Between the page that asks "Skip Ada's turn?" and the click, Ada may post. Give `skipTurn()` the turn the page showed, its
`member` and its `since`: when another turn has begun, it passes none and raises `TurnChanged`, whose `$turn` says who
plays now.

```php
try {
    $pbp->skipTurn($scene, $gameMaster, $now, $seenMember, $seenSince);
} catch (TurnChanged $changed) {
    $message = \sprintf('It’s %s’s turn now. No turn skipped.', $names->of($changed->turn->member));
}
```

The message does not say why the player before was passed over: an absence is theirs to tell.

`declareAbsence()` takes the absence and the moment it is declared. An absence already over at that moment is refused;
declaring again an absence the member keeps gives the one kept; and each member, the game master too, keeps 20
absences not over yet, so that no one fills the game with them.

`pace()` tells, for each player, when they last posted, when the table expects their next post, whether they are away
and whether they are late. An open scene waits for a player on their turn in ordered mode; in free mode, from the
first post they read after their own last one. A player is late once the earliest wait has passed, unless an absence
covers that moment.

## The archive

`archiveQuiet()`, which an application runs on a schedule, archives every open scene whose last activity is at least
`archiveAfterDays` old. The game master also archives a scene with `archive()`. An archived scene keeps its thread
and takes neither posts nor edits. `reopen()` takes it up again: the players unseated since it was archived leave it,
the turn starts over from then with the participant it rested with, or whoever now holds their place, and the quiet is
counted from then.
