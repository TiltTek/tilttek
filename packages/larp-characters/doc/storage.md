# The stored forms

A template, a character and a LARP résumé are kept as plain values, in a JSON column or a file. Each form has its
version; reading checks every key — none missing, none unknown —, every type and every bound, and names the place of a
refusal, as `sections[1].fields[0].max_length: a whole number.`

## A template

```php
['version' => 1, 'game' => 'passes', 'template' => 2, 'sections' => [[
    'key' => 'identity', 'title' => 'Identity', 'fields' => [
        ['key' => 'faction', 'label' => 'Faction', 'type' => 'choice', 'required' => true, 'visibility' => 'player',
         'options' => ['North', 'South']],
        ['key' => 'secret', 'label' => 'Secret', 'type' => 'long-text', 'required' => false, 'visibility' => 'team',
         'max_length' => 10000],
    ],
]]]
```

| Type | Its own keys |
|---|---|
| `text`, `long-text` | `max_length` |
| `number` | `min`, `max` |
| `choice`, `choices` | `options` |
| `yes-no` | — |
| `list` | `max_items`, `max_length` |

A template whose choices require one another adds a last key, left out when there are none:

```php
'requirements' => [['field' => 'spells', 'option' => 'Fireball', 'needs' => 'class', 'options' => ['Mage', 'Sorcerer']]]
```

`TemplateCodec::toArray()` writes it; `fromArray()` reads it back.

## A character

```php
['version' => 1, 'game' => 'passes', 'template' => 2, 'id' => 'aldric', 'name' => 'Aldric the Grey',
 'player' => 'Marie', 'values' => ['faction' => 'North', 'skills' => ['Herbalism']]]
```

`CharacterCodec::fromArray($data, $template)` reads a character with the template of its game and version, and
refuses a form of another version: `template: the character was written against another version than 2: rebase it.`
`CharacterCodec::rebase($data, $template)` reads it with any version of the template of its game, and sets aside the
values the template refuses, as [Characters](characters.md) explains. A form of another game is refused by both.

## A LARP résumé

```php
['version' => 1, 'owner' => 'marie', 'sharing' => 'organisers', 'teams' => ['passes'],
 'consentedAt' => '2026-12-16T20:00:00+00:00',
 'records' => [['game' => 'Passes', 'year' => 2024, 'role' => 'player', 'character' => 'Aldric', 'hidden' => false]]]
```

`PlayHistoryCodec` keeps the consent with the résumé: `sharing` is `nobody`, `organisers` or `everyone`; `teams` is
empty unless the résumé is shared with the teams of the games it names; `consentedAt`, an ATOM moment, is null exactly
when nobody else reads it. A form whose consent does not hold together is refused, so that a résumé read back is never
shared wider than its owner chose. The care notes have no stored form: the library never keeps them.
