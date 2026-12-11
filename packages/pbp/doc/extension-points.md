# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the games | Implement `Contract\PbpStoreInterface`; the service checks every rule before it writes, `saveScene()` refuses a scene that does not follow the revision kept, and `addPost()` keeps the post and its scene both or neither. |
| Roll the dice | Pass a `Random\Randomizer` to `PlayByPost`: a secure engine in production, a seeded one in tests; pass a `Tilttek\Dice\DiceRoller` built with other limits or custom dice. |
| Notify the table | Read `Post::$silent`, `Post::$kind` and `Post::$recipients` after `post()`: a silent post notifies nobody, a whisper only its recipients and the game master. |
| Archive the quiet scenes | Run `archiveQuiet()` on a schedule, once a day for instance. |
| Remind late players | Read `pace()` on a schedule, and remind those whose `late` is true. |
| Show a sheet | Link `Post::$character`, the identifier of the character's sheet, to the application's sheets. |
