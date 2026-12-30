# Pages

| Route | Address | What it does |
|---|---|---|
| `tilttek_random_character_index` | `GET /` | The choice of the rules, by system, and the button. |
| `tilttek_random_character_roll` | `POST /` | Rolls a character by the rules of the field `rules`, then goes to its address. |
| `tilttek_random_character_show` | `GET /{rules}?seed=…` | The character of a seed; without a seed, the button with these rules chosen. |
| `tilttek_random_character_take` | `POST /{rules}/sheet` | [Makes a sheet](extension-points.md#make-a-sheet) of the character. |

After the roll, the heading of the character receives the focus: its name, or the label of its rules when it has none.
Then come its attributes, by their full name and their abbreviation, the points left when they were bought, its fields,
and the sources of its system and of its tables. A text that is not in the language of the page says its own.

## The address of a character

The button draws a seed at random, and the address holds it: whoever opens it sees the same character. Change the rules
or a table, and the same address may give another one: keep a character that matters on a sheet.

A seed is a text of 1 to 256 characters, so an application may write an address with a seed of its own, such as the
number of a table. The page asks no seed on purpose: one typed by a person, a name for example, would stay in the logs
of the server and in the history of the browser.

The pages ask search engines not to list them, and no cache keeps them.

## The button on another page

```twig
<twig:TilttekRandomCharacter:Roll />
<twig:TilttekRandomCharacter:Roll rules="lanterns.wanderer" />
<twig:TilttekRandomCharacter:Roll selected="lanterns.wanderer" />
```

The first gives the choice, the second rolls by one set of rules, the third chooses it at first. The component draws
nothing while the pages are off, or when there are no such rules.

## The labels

The page makes the keys of your documents readable: `far_from` becomes "Far from". To write them yourself, in each
language, add them to the texts of the bundle:

```yaml
# translations/tilttek_random_character+intl-icu.en.yaml
rules.lanterns.wanderer: A wanderer of the river
fields.home: Where they come from
values.far_from: Far from
```

```yaml
# translations/tilttek_random_character+intl-icu.fr.yaml
rules.lanterns.wanderer: Un vagabond de la rivière
fields.home: D'où il vient
values.far_from: Loin de
```

`rules.` is followed by the key of the rules, `fields.` by that of a field, and `values.` by a name in a structured
result.

## The limit

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        random_character: { policy: sliding_window, limit: 60, interval: '1 minute' }
```

Name it in `rate_limiter: limiter.random_character`. It counts by address every page that rolls, shared ones included:
the button counts for two, the roll and the page it goes to. Beyond the limit, the page answers 429 and says when to come
back.

## What is refused

| Answer | When |
|---|---|
| 400 | The seed is empty, longer than 256 characters or not in UTF-8. |
| 403 | A sheet is asked with an expired form, or by a person who may not make one. |
| 404 | The rules are unknown, the pages are off, or a sheet is asked and the application makes none. |
| 422 | The rules gave no character: the log says why. Or the application refused the sheet, and the page says why. |
| 429 | Too many characters were rolled from the same address. |

The roll carries no CSRF token, because it changes nothing. Making a sheet does carry one.
