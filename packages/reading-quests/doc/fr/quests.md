<!-- phil-dev source-sha256=0e87789f4dbe4a9e624c6f61b15c1f02232958b3c0297c4d135807f255839d16 -->
# Quêtes

Les quêtes de `tilttek/quests` lisent les activités que la bibliothèque enregistre. `ReadingSteps` construit leurs
étapes ; une configuration écrit les mêmes étapes avec les verbes.

## Étapes

```php
use Tilttek\ReadingQuests\ReadingSteps;
use Tilttek\ReadingQuests\ReadingUnit;

ReadingSteps::start('open-a-supplement', ['supplement' => true]);           // open a book
ReadingSteps::finish('three-local-authors', 3, ['author_region' => 'qc']);  // finish books
ReadingSteps::read('read-300-pages', 300, ReadingUnit::Pages, ['system' => 'dnd5e']); // read an amount
```

| Méthode | Verbe | Mesure | Cible |
|---|---|---|---|
| `start()` | `book.started` | Count | 1 |
| `finish()` | `book.finished` | Count | Le nombre de livres, 1 par défaut |
| `read()` | `book.read` | Total | Les pages ou les minutes ; seules les activités de cette unité comptent |

Les faits sont ceux que le livre doit porter, comparés strictement : `true` n'est pas `1`. Une étape sans faits accepte
tous les livres. Un livre relu compte de nouveau pour `finish()`.

## Dans une configuration

Les mêmes quêtes, lues par le `QuestReader` de `tilttek/quests` :

```yaml
winter-reading:
    opens: '2026-12-21'
    closes: '2027-03-20'
    steps:
        - { code: rulebook, verbs: ['book.finished'], context: { system: dnd5e, supplement: false } }
        - { code: pages, verbs: ['book.read'], total: 300, context: { unit: pages } }
    rewards: [{ kind: badge, code: winter-reader }]

local-authors:
    kind: community
    steps:
        - { verbs: ['book.finished'], count: 100, context: { author_region: qc } }
```

Une étape de `book.read` nomme son unité dans son contexte, pour que des pages et des minutes ne s'additionnent jamais.

## Défis thématiques

Un défi est une quête dont les étapes choisissent les livres par leurs faits : lire un livre d'un auteur d'ici, un
supplément de règles, un livre d'un autre système de jeu, un livre de plus de 400 pages. Les faits sont ceux de
l'application : elle met sur chaque livre les faits que ses défis lisent, et ajoute un fait quand un nouveau défi en a
besoin.

## Ce que les quêtes en font

Tout le reste relève de `tilttek/quests` : les calendriers, les chaînes, les défis d'équipe et de communauté, les
duels, les récompenses déclarées. Les quêtes rejouent le journal quand une définition change, si bien qu'une étape
ajoutée à un défi en cours compte les livres déjà lus.
