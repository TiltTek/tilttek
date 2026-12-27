# tilttek/polyglot

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/polyglot/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/polyglot)

**Show each player only the words their character understands: languages, scripts, partial understanding, and hidden words
that never reach the page.**

tilttek/polyglot is a plain PHP library for the games where a message in the language of the dwarves is not read by
everyone at the table. The application gives each character their languages — what they speak, understand, read and
write, each as a proficiency of 0 to 100 — and the scripts they know. A message is said or written in a language; the
library renders, for each character, the text they get: every word, some words, the sounds of the original wording, or
nothing. The words a character does not get are obscured before the text leaves the server, so the page never holds what
they cannot read.

- **Four skills, apart**: speaking, understanding, reading and writing, so that a character may understand a language
  they cannot speak, or speak one they cannot read.
- **Scripts apart from languages**: reading asks for the script and the language; a character who knows the runes
  sounds out an inscription of the dwarves without understanding it, transliterated into the letters of the table.
- **Partial understanding**: a proficiency is the share of the words a character gets, drawn from the seed of the
  message, so the same character sees the same words every time and a better speaker gets every word a weaker one gets.
- **Related languages**: who understands one language may get part of a message in another, at the share the
  application gives.
- **Words everyone knows**: a proper name or a well-known cry, marked in the message, is never hidden.
- **Translations apart from the message**: the gloss of a scholar or the words of an interpreter, read by whoever gets
  them better than the message itself.
- **Skills lent for a scene**: a spell or an interpreter combined with a character's own skills, at the higher
  proficiency.
- **Nothing sent that is not understood**: the obscured words never reach the audience; the obscurer is replaceable.
- **Bounded and checked input**: UTF-8 everywhere, 64 KiB a message, 255 bytes a name; fuzzed.
- **Worker-safe**: immutable values, a stateless interpreter.

## Status

| Part | State |
|---|---|
| `Language`, `Script`: the languages and their writing systems, with transliteration | Implemented and tested |
| `LanguageSkills`, `Skill`: what a character speaks, understands, reads and writes | Implemented and tested |
| `Message`, `Medium`: what is said or written, its original wording, its translations | Implemented and tested |
| `Interpreter`, `Comprehension`, `Understanding`: what each character gets of a message | Implemented and tested, fuzzed |
| `Obscurer`, `GlyphObscurer`: what stands in place of a word not understood | Implemented and tested |
| The bundle: the language sheet of a character, the message board of a scene | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Languages and messages](doc/languages.md) | Skills, scripts, messages and what each character gets of them. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/polyglot
```

```php
use Tilttek\Polyglot\Interpreter;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\LanguageSkills;
use Tilttek\Polyglot\Message;
use Tilttek\Polyglot\Script;
use Tilttek\Polyglot\Skill;

$runes = new Script('runes', 'Runes');
$dwarvish = new Language('dwarvish', 'Dwarvish', $runes);

$bruni = LanguageSkills::none()->withAll($dwarvish, 100)->withScript($runes);
$elara = LanguageSkills::none()->with($dwarvish, Skill::Understand, 50);

$message = Message::spoken('The bridge falls at dawn, run to the hills', $dwarvish, 'letter-1');

foreach (new Interpreter()->understandAll($message, ['bruni' => $bruni, 'elara' => $elara]) as $character => $comprehension) {
    echo $character, ': ', $comprehension->text, "\n";
}
// bruni: The bridge falls at dawn, run to the hills
// elara: ••• •••••• falls at ••••, ••• to ••• •••••
```

## Requirements

PHP 8.5 or later with `ext-mbstring`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
