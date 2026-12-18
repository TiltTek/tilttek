# Exceptions

Every exception of the library implements `Exception\SoundboardExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidSound` | A key, a name, a source, a duration, a size, an emoji, a volume, a gap, a fade, a limit or a stretch is out of its shape or its bounds; a board, an ambience or a playlist holds too many; a board holds a key twice or not at all. Extends `InvalidArgumentException`. | `The sound "roar" lasts 6000 milliseconds, more than the 5200 allowed.` |
| `Exception\PlayRefused` | A player asks to play a sound of a board that does not let them. Extends `RuntimeException`. | `The board does not let "eve" play "roar".` |

A text given by the caller is quoted in the message and cut to 40 bytes.
