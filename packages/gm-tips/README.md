# tilttek/gm-tips

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/gm-tips/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/gm-tips)

**Short advice for game masters, picked for the situation at hand, such as a quiet player or a fight that drags, and
written with its sources cited.**

tilttek/gm-tips is a plain PHP library. The game master says what they are facing — a quiet player, a fight that
drags, players who left the planned road — and at which moment of the session: preparing, opening, playing, closing or
afterwards. The library picks the tips that answer it from a book of short advice, each tagged with the situations it
answers and the moments it fits. It ships seventeen tips in English and in French, written in their own words, with the
works they draw on cited; an application adds its own, or rewrites the built-in ones.

- **Tagged by situation**: a tip answers one or more situations, named by plain tags; thirteen are built in, and an
  application may use its own.
- **By moment**: preparation, opening, play, closing, afterwards; a tip may fit any moment.
- **The best match first**: the tips that answer more of the situations come first; among equals, the order is drawn
  from a seed, so the same session gets the same advice and another one gets a different pick.
- **Not twice**: the tips already shown are left out on request.
- **Sources cited, never quoted**: each built-in tip is written in its own words; the works it draws on are named and linked.
- **Yours to extend**: add tips, rewrite a built-in one by giving its identifier, merge books, remove tips.
- **Bounded and checked input**: slugs for identifiers and tags, UTF-8 texts of bounded length, web links only; fuzzed.
- **Worker-safe**: immutable values, a stateless advisor.

## Status

| Part | State |
|---|---|
| `Tip`, `Source`, `Tag`, `Moment`: a piece of advice, the works it draws on, its situations and moments | Implemented and tested |
| `TipBook`: the tips by identifier, merged, rewritten or removed | Implemented and tested |
| `Situation`, `Advisor`, `Advice`: the tips that answer what the game master faces | Implemented and tested, fuzzed |
| `BuiltInTips`: seventeen tips in English and in French | Implemented and tested |
| The bundle: the advice beside the session plan, the tips of a community | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Situations and advice](doc/advice.md) | Tips, tags, moments, the built-in tips and how the advisor picks. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/gm-tips
```

```php
use Tilttek\GmTips\Advisor;
use Tilttek\GmTips\BuiltInTips;
use Tilttek\GmTips\Moment;
use Tilttek\GmTips\Situation;
use Tilttek\GmTips\Tag;

$advisor = new Advisor(BuiltInTips::forLocale('en'));

foreach ($advisor->advise(Situation::at(Moment::Play, Tag::DRAGGING_FIGHT, Tag::LOW_ENERGY), 2) as $advice) {
    echo $advice->tip->title, ': ', $advice->tip->advice, "\n";
}
// Change what the fight is about: Add a goal in the middle of the fight: ...
// (then one of the tips that answer one of the two situations)
```

## Requirements

PHP 8.5 or later with `ext-mbstring`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
