# Exceptions

Every exception of the library implements `Exception\PbpExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidPbp` | An identifier is out of the shape of tilttek/player-knowledge; a title, a summary, a character's name, a body, a reason or a dice expression is too long or has a control character, or one of them that may not be blank is; a pace, a delay, a count or a place is out of its range; an absence ends before it starts, or is declared once over, or past the 20 a member keeps ahead; a post in character names nobody, or a post out of character or a whisper names a character; a whisper names no recipient, one twice or its author, or another post names one; a post is edited before it was sent; a scene invites a participant twice, or opens not new; a player names a non-player character; the game refuses links and the body or the summary has one; a dice expression does not roll; a game or a scene is past its limits. Extends `InvalidArgumentException`. | `The dice expression "2d" does not roll: …` |
| `Exception\PbpConflict` | An identifier is taken; the game master is seated, or a member or a character twice; a player leaves while in an open scene; a member is not a player of the game, or not in the scene; a scene is archived, or reopened while open or before its last activity; a post is dated before the last activity of its scene; it is another player's turn, or nobody's; a post hidden or that rolled dice is edited, or an edit writes a roll; a post is hidden twice; a scene was saved by another writer first. Extends `DomainException`. | `It is not the turn of "member-ben" in the scene "the-inn".` |
| `Exception\TurnChanged` | The turn is no longer the one `skipTurn()` was asked to pass; `$turn` says whose it is. Extends `DomainException`. | `The turn changed in the scene "the-inn": it is now the turn of "member-ben". No turn is passed.` |
| `Exception\NotAllowed` | The member is not the game master, not in the scene, not seated at the game, or not the author of the post. Extends `DomainException`. | `Only the game master of "night-falls" does this.` |
| `Exception\GameNotFound` | No game has the identifier. Extends `DomainException`. | `No game "night-falls".` |
| `Exception\SceneNotFound` | No scene has the identifier. Extends `DomainException`. | `No scene "the-inn".` |
| `Exception\PostNotFound` | The scene has no post at this place. Extends `DomainException`. | `No post 4 in the scene "the-inn".` |
