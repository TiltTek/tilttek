# Game ciphers

Three ciphers players solve by hand, to write the text of a puzzle or a letter of the campaign. Each implements
`Cipher\GameCipher`: its `name()`, `encipher($plainText, $key)` and `decipher($cipherText, $key)`. The same text and key
always give the same result.

| Cipher | Name | Key | `Attack at dawn!` |
|---|---|---|---|
| `Cipher\Caesar` | `caesar` | A shift from `-25` to `25`, or the letter `A` becomes: `3` or `D` | `Dwwdfn dw gdzq!` |
| `Cipher\Vigenere` | `vigenere` | A keyword of 1 to 100 letters: `LEMON` | `Lxfopv ef rnhr!` |
| `Cipher\Pigpen` | `pigpen` | A keyword of 100 letters at most, or nothing | `⌟⟩⟩⌟⌞⊔̇ ⌟⟩ ⊐⌟∨̇□̇!` |

```php
use Tilttek\PuzzleBuilder\Cipher\Vigenere;

$vigenere = new Vigenere();
$vigenere->encipher('Meet me at the old oak', 'TILTTEK');   // the text handed to the players
$vigenere->decipher($enciphered, 'TILTTEK');                // "Meet me at the old oak"
```

## What is turned, what is kept

- Only the 26 letters `A` to `Z` are turned. Digits, spaces, punctuation and every other character stay where they
  stand, so a text keeps its shape on the page.
- Accents are dropped before the text is turned, in the text and in a keyword: `é` is read as `e`. A mark left on a
  letter would tell which letter it hides. `decipher()` gives the text back without them.
- Caesar and Vigenère keep the case of each letter. Pigpen has none: `decipher()` gives capitals.
- Vigenère moves to the next letter of its keyword at each letter of the text only, as by hand.

## Pigpen

Each letter becomes the outline of its cell in four grids: `A` to `I` in a tic-tac-toe grid, read row by row, `J` to `R`
in a second one with a dot, `S` to `V` in an X — top, left, right, bottom —, `W` to `Z` in a second X with a dot.

| Cell | Top left | Top | Top right | Left | Centre | Right | Bottom left | Bottom | Bottom right |
|---|---|---|---|---|---|---|---|---|---|
| Glyph | `⌟` | `⊔` | `⌞` | `⊐` | `□` | `⊏` | `⌝` | `⊓` | `⌜` |

| Wedge | Top | Left | Right | Bottom |
|---|---|---|---|---|
| Glyph | `∨` | `⟩` | `⟨` | `∧` |

As text, a dotted cell is its outline followed by a combining dot, U+0307: `⌟̇` is `J`. An application that draws the
glyphs instead reads them with `Pigpen::glyphs()`: a `Cipher\PigpenGlyph` for each letter, with its
`Cipher\PigpenShape` and whether it is dotted, and the other characters as text.

A keyword fills the grids with its letters first, each once, then with the rest of the alphabet in order: with `TILT`,
`T` is the top left cell, `I` the top one, `L` the top right one, and `A` the left one. An empty key keeps the
alphabet in order.

## Bounds

A text holds 20 000 characters at most, and a key 100. A text that is not UTF-8, a key out of its shape, or one too
long is refused with `Exception\InvalidCipher`, whose message says what was expected.

## Not for secrets

These ciphers make a puzzle; they protect nothing. Anyone who knows the cipher reads the text by hand in minutes. Keep
the answer of a puzzle in its `Answer\AnswerKey`, on the server, never in the enciphered text alone.

## In a letter of the campaign

`name()` and `encipher()` have the shape of `Tilttek\InCharacterMail\Contract\GameCipherInterface`: an adapter of the
application hands them to tilttek/in-character-mail, as [Extension points](extension-points.md) shows.
