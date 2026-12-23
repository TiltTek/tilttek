# Languages and messages

## Languages and scripts

A `Language` is a language of the game world: an identifier, a name, and the `Script` it is usually written with. A
language without a script is only spoken, such as a drum talk; `isWritten()` says which. Two languages with the same
identifier are the same language, whatever their names.

A `Script` is a writing system, apart from the languages written with it: the same runes may write the language of the
dwarves and that of the giants. Its transliteration maps each sequence of the script to the letters of the table, and
`transliterate()` renders a text with it, the longest sequence first; what the map does not name stays as it is.

```php
$runes = new Script('runes', 'Runes', ['ᛗ' => 'm', 'ᛖ' => 'e', 'ᛚ' => 'l']);
$runes->transliterate('ᛗᛖᛚᛚon'); // mellon
```

## A character's skills

`LanguageSkills` holds what a character does with each language, as a proficiency of 0 to 100 for each `Skill`:
`Speak`, `Understand`, `Read` and `Write`. The application maps the ranks of its game system to it: a native or a
fluent speaker at 100, a beginner at 25. The scripts a character knows are kept apart, by identifier.

```php
$skills = LanguageSkills::none()
    ->withAll($common, 100)
    ->with($dwarvish, Skill::Understand, 60)
    ->with($dwarvish, Skill::Speak, 30)
    ->withScript($letters);

$skills->canSpeak($dwarvish);         // true
$skills->canWrite($dwarvish);         // false: no skill, and the runes are not known
$skills->languageIds();               // ['common', 'dwarvish']
```

`canWrite()` asks for the writing skill and for the script: the language's own, unless another one is given.

`combinedWith()` keeps the higher proficiency of each skill and every script of both: a spell of comprehension, an
interpreter at the character's side, or a magic item, lent for one scene without changing the character.

## Messages

A `Message` is said with `Message::spoken()` or written with `Message::written()`, with the script of its language
unless another one is given; a language without a script cannot be written without naming one.

- Its **content** is the meaning, in the language of the table.
- Its **seed** decides which words a partial proficiency gets. Keep it with the message — its identifier, or that of
  the scene and the line — so that a character sees the same words on every page.
- Its **original**, given with `withOriginal()`, is the in-world wording: the sounds a listener hears, and the letters a
  reader of its script sounds out without understanding them.
- Its **translations**, given with `withTranslation()`, are versions in other languages, reached the same way, spoken or
  written: the gloss of a scholar, the words of an interpreter.

A message is server-side. The application keeps it, and sends each character the text of their comprehension, never
the message.

## What a character gets

`Interpreter::understand()` gives a `Comprehension`: the `text` to send, the `Understanding`, the `language` of the
version read, the `proficiency` it was read with, and whether it was a translation.

1. The proficiency of a heard message is the skill `Understand`; that of a written one, the skill `Read`, or 0 when the
   character does not know its script.
2. The version read is the message, or a translation the character gets strictly better; on a tie, the message.
3. Each word is got when its draw, from 0 to 99, hashed from the seed and the place of the word, is below the
   proficiency. At 0 no word is got, at 100 every word is; a higher proficiency gets every word a lower one gets.
4. Every word got: `Full`. Some: `Partial`, the others obscured. None: a listener hears the original wording, and a
   reader of the script sounds it out, transliterated — `SoundedOut`; without an original, or without the script,
   `None`, every word obscured.

A word is a run of letters, marks and digits, joined by an apostrophe or a hyphen: `L'épée-courte` is one word. A run
of symbols, emoji or private-use characters is obscured the same way, on the draw of the word that would stand there. Spaces
and punctuation are kept.

`understandAll()` does the same for a whole audience, keyed the way the application knows its characters.

## Obscured words

The default `GlyphObscurer` replaces each character of a word, or of a run of symbols, by `•`, or by the glyph given: the reader sees how long
the words are, never their letters. An application that would rather hide the length too, or show the words of an
invented language, gives the interpreter its own `Obscurer`.
