<!-- phil-dev source-sha256=76d5915dab970222eab25978889724d12e2714e84f9f1d504c0f7ac752f64d00 -->
# Les formes stockées

Un gabarit, un personnage et un CV de GNiste se gardent en valeurs simples, dans une colonne JSON ou un fichier.
Chaque forme a sa version ; la lecture vérifie chaque clé — aucune manquante, aucune inconnue —, chaque type et chaque
borne, et nomme le lieu d'un refus, comme `sections[1].fields[0].max_length: a whole number.`

## Un gabarit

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

| Type | Ses propres clés |
|---|---|
| `text`, `long-text` | `max_length` |
| `number` | `min`, `max` |
| `choice`, `choices` | `options` |
| `yes-no` | — |
| `list` | `max_items`, `max_length` |

Un gabarit dont des choix en exigent d'autres ajoute une dernière clé, omise quand il n'y en a aucun :

```php
'requirements' => [['field' => 'spells', 'option' => 'Fireball', 'needs' => 'class', 'options' => ['Mage', 'Sorcerer']]]
```

`TemplateCodec::toArray()` l'écrit ; `fromArray()` le relit.

## Un personnage

```php
['version' => 1, 'game' => 'passes', 'template' => 2, 'id' => 'aldric', 'name' => 'Aldric the Grey',
 'player' => 'Marie', 'values' => ['faction' => 'North', 'skills' => ['Herbalism']]]
```

`CharacterCodec::fromArray($data, $template)` lit un personnage avec le gabarit de son jeu et de sa version, et refuse
la forme d'une autre version : `template: the character was written against another version than 2: rebase it.`
`CharacterCodec::rebase($data, $template)` le lit avec n'importe quelle version du gabarit de son jeu, et met de côté
les valeurs que le gabarit refuse, comme l'explique [Personnages](characters.md). La forme d'un autre jeu est refusée
par les deux.

## Un CV de GNiste

```php
['version' => 1, 'owner' => 'marie', 'sharing' => 'organisers', 'teams' => ['passes'],
 'consentedAt' => '2026-12-16T20:00:00+00:00',
 'records' => [['game' => 'Passes', 'year' => 2024, 'role' => 'player', 'character' => 'Aldric', 'hidden' => false]]]
```

`PlayHistoryCodec` garde le consentement avec le CV : `sharing` vaut `nobody`, `organisers` ou `everyone` ; `teams` est
vide sauf quand le CV est partagé avec les équipes des jeux qu'il nomme ; `consentedAt`, un moment ATOM, est nul
exactement quand personne d'autre ne le lit. Une forme dont le consentement ne tient pas ensemble est refusée, pour
qu'un CV relu ne soit jamais partagé plus largement que son titulaire l'a choisi. Les notes de soins n'ont pas de forme
stockée : la bibliothèque ne les garde jamais.
