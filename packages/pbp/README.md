# tilttek/pbp

**Play by post, in scene threads.**

tilttek/pbp is a plain PHP library. It runs a tabletop game played through written posts: the game master opens a
thread for each scene and invites the players who take part, the players answer at the pace the table announced, and
the dice written in a post roll when it is sent.

- **Scene threads by invitation**: the game master opens a scene with the players it concerns, invites them and takes
  them out while it is open; a player reads and posts only in the scenes they are in, the game master in all of them.
- **In character and out of it**: a post speaks for the author's character, linked to its sheet; an emote shows what
  the character does; a post out of character is table talk; a whisper reaches only its recipients and the game
  master. The game master voices any non-player character by name.
- **Dice rolled on sending**: every `[roll]1d20+5[/roll]` of a post is rolled by tilttek/dice when the post is sent,
  and kept with every die. A post that rolled dice is never edited, and an edit rolls nothing.
- **Turns, pace and absences**: a scene is played freely or in turn; the game announces its pace — a post a day by
  default —, `pace()` tells who the table waits for and who is late, and a declared absence passes the turn on and
  keeps a player from counting late. The game master skips a silent player's turn.
- **Where the story stands**: the game master keeps a short summary of each scene, for a player who comes back after
  weeks.
- **Quiet scenes archived, and taken up again**: a scene quiet for the days the game allows is archived with its
  thread; the game master reopens it, and the turn starts over from then.
- **Moderation**: the game master hides a post from the players with its reason; a game may refuse every post that
  carries a link; a post may be sent silent, to notify nobody.
- **Bounded and checked**: 50 players and 1,000 scenes per game, 20 absences ahead per member, 20 participants and
  10,000 posts per scene, 20 rolls per post; a store that saves a scene over the revision it read; fuzzed.

## Status

| Part | State |
|---|---|
| `Game`, `Player`, `Absence`, `Scene`, `Post`, `Roll`: the values | Implemented and tested |
| `PlayByPost`: the players, the scenes and their summaries, the posts, the turns, the pace and the archive | Implemented and tested, fuzzed |
| `Turn`, `PaceStatus`, `PostKind`, `TurnMode`, `SceneStatus` | Implemented and tested |
| `Store\InMemoryPbpStore`: the store of the tests | Implemented and tested |
| The bundle: a Doctrine store, the threads on screen, the notifications and the scheduled archive | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Play by post](doc/play-by-post.md) | Games and players, scenes, posts and who reads them, dice, turns, pace and absences, the archive. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/pbp
```

```php
use Tilttek\Pbp\Game;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\PlayByPost;
use Tilttek\Pbp\PostKind;
use Tilttek\Pbp\Scene;
use Tilttek\Pbp\TurnMode;

$pbp = new PlayByPost($store);

$pbp->createGame(new Game('night-falls', 'member-ana', 'Night falls', paceHours: 24));
$pbp->seat(new Player('night-falls', 'member-ben', 'sheet-brienne', 'Brienne', $now), 'member-ana');
$pbp->openScene(new Scene('the-inn', 'night-falls', 'The inn', $now, ['member-ben'], TurnMode::Ordered), 'member-ana');

$pbp->post('the-inn', 'member-ana', PostKind::InCharacter, 'What will it be?', $now, npc: 'The innkeeper');
$pbp->post('the-inn', 'member-ben', PostKind::InCharacter, 'An ale. [roll]1d20+2[/roll]', $later);

$thread = $pbp->thread('the-inn', 'member-ben');
$late = $pbp->pace('night-falls', $tomorrow);
```

## Requirements

PHP 8.5 or later, and tilttek/dice.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
