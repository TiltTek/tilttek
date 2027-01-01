# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Game` | A game played by post: game master, pace, days before a quiet scene is archived, links allowed. |
| `Player` | A member seated at the game, with the identifier of their character's sheet and its name. |
| `Absence` | An absence declared ahead; `covers()`, `sameAs()`. |
| `Scene` | A scene thread, its participants, its turn, its count of posts, its summary and its revision: `isOpen()`, `isParticipant()`, `lastActivity()`, `withParticipants()`, `afterPost()`, `turnPassed()`, `summarized()`, `archived()`, `reopened()`, `readAs()`. |
| `SceneStatus` | Open or archived. |
| `TurnMode` | Free or ordered. |
| `Post` | A post of a scene, with its character, its recipients and its rolls: `isHidden()`, `isReadBy()`, `edited()`, `hidden()`. |
| `PostKind` | In character, out of character, emote or whisper; `isInCharacter()`. |
| `Roll` | A dice expression rolled when its post was sent, with every die. |
| `Turn` | Whose turn it is, since when and until when; `isLate()`. |
| `PaceStatus` | Where one player stands against the pace of the table. |
| `PlayByPost` | The service: `createGame()`, `game()`, `seat()`, `unseat()`, `players()`, `declareAbsence()`, `absences()`, `isAbsent()`, `openScene()`, `scene()`, `scenes()`, `summarize()`, `invite()`, `uninvite()`, `post()`, `edit()`, `hide()`, `thread()`, `turn()`, `skipTurn()`, `archive()`, `reopen()`, `archiveQuiet()`, `pace()`. |
| `Contract\PbpStoreInterface` | Keeps the games, the players, the absences, the scenes and the posts. |
| `Store\InMemoryPbpStore` | The store of the tests. |
| `Exception\PbpExceptionInterface` | Every exception of the library. |
| `Exception\InvalidPbp` | A value out of its shape or its bounds. |
| `Exception\PbpConflict` | A change the game cannot take. |
| `Exception\TurnChanged` | The turn to skip is over; `$turn` is the one of now. |
| `Exception\NotAllowed` | A member who may not do this. |
| `Exception\GameNotFound` | No game. |
| `Exception\SceneNotFound` | No scene. |
| `Exception\PostNotFound` | No post at this place. |
