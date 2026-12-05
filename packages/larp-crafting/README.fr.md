<!-- phil-dev source-sha256=d06809caf816eb9a5b2bb08a60c79f65a32ff8fc89bd0387dd6c69f967b8fe9e -->
# tilttek/larp-crafting

**Faire vivre l'artisanat d'un GN : compétences, ateliers et minutes de jeu pour chaque recette, ingrédients pris au
départ, cartes d'objet signées que l'équipe peut vérifier.**

tilttek/larp-crafting est une bibliothèque PHP simple, bâtie sur `tilttek/crafting`. Le livre de recettes reste celui
de `tilttek/crafting` — ingrédients par objet ou par étiquette, outils, produits, évolutions — ; ce paquet ajoute à
chaque recette les règles d'un jeu de rôle grandeur nature et fait vivre la fabrication sur le terrain : un forgeron à
la forge prend deux pièces de métal, travaille trente minutes de jeu, puis revient chercher l'épée et la carte qui
l'accompagne.

- **Des règles par recette** : jusqu'à 8 compétences à un niveau de 1 à 20, un atelier — une forge, un laboratoire —,
  0 à 1 440 minutes de jeu par répétition, et quand on peut la fabriquer : sur le terrain par défaut, entre deux GN, ou
  les deux.
- **Une seule configuration** : les règles se placent à côté des ingrédients, dans les valeurs simples que lit
  `tilttek/crafting`, et sont réécrites avec elles ; le lecteur est passé au fuzzing.
- **Pourquoi pas, en phrases** : les compétences du personnage, le moment et l'atelier sont vérifiés avant que rien ne
  bouge, et chaque raison du refus est donnée.
- **Les ingrédients au départ, les objets à la fin** : une fabrication minutée prend ses ingrédients dans une
  fabrication atomique de l'inventaire et donne ses objets, une fois prêts et récupérés, dans une seconde ; une
  fabrication interrompue perd ses ingrédients. Une recette sans durée est fabriquée d'un coup.
- **Sûr sur un mauvais réseau** : chaque fabrication a une clé ; redemandée après une coupure, elle reprend sans
  déplacer aucun objet deux fois, et les requêtes simultanées sont départagées par des versions.
- **Des cartes d'objet que l'équipe peut vérifier** : une carte par objet donné, avec ses étiquettes, un numéro de
  série et un code de 12 caractères — HMAC-SHA-256 sous une clé dérivée par HKDF du secret du jeu, en base 32 de
  Crockford pour que I, L et O tapés par erreur se lisent encore —, une expiration, et quatre anciens secrets encore
  acceptés.
- **Sûr en worker** : des valeurs immuables, un service sans état, des événements qui ne nomment que des identifiants.

## État

| Partie | État |
|---|---|
| `LarpRecipe`, `SkillRequirement`, `CraftingWindow` | Implémentés et testés |
| `LarpRecipeBook` et sa forme en valeurs simples | Implémentés et testés, passés au fuzzing |
| `Skills`, `CraftingContext`, `Eligibility` | Implémentés et testés |
| `LarpCrafter` : aperçu, recettes démarrables, démarrage, récupération, interruption | Implémentés et testés |
| `Job`, `JobState` et leur forme stockée | Implémentés et testés |
| `ItemCards`, `ItemCard`, `CardSigner`, `CardCheck` | Implémentés et testés |
| Événements `CraftStarted`, `CraftFinished`, `CraftInterrupted` | Implémentés et testés |
| Le magasin des fabrications en mémoire et son contrat | Implémentés et testés |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, installation et câblage. |
| [Écrire les recettes](doc/fr/writing-recipes.md) | Compétences, ateliers, minutes, fenêtres, la configuration. |
| [Fabriquer sur le terrain](doc/fr/crafting.md) | Aperçu, recettes démarrables, démarrage, récupération, interruption, reprise après une coupure. |
| [Cartes d'objet](doc/fr/item-cards.md) | Numéros de série, codes, expiration, vérification d'une carte, remplacement d'un secret. |
| [Stockage](doc/fr/storing.md) | Le contrat du magasin des fabrications, la forme stockée, les versions. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzzing et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/larp-crafting
```

```php
use Tilttek\LarpCrafting\CraftingContext;
use Tilttek\LarpCrafting\LarpCrafter;
use Tilttek\LarpCrafting\LarpRecipeBook;
use Tilttek\LarpCrafting\Skills;
use Tilttek\LarpCrafting\Store\InMemoryJobStore;

$book = LarpRecipeBook::fromArray(['recipes' => [
    'iron-sword' => [
        'ingredients' => [['tag' => 'metal', 'quantity' => 2], ['item' => 'anvil', 'consumed' => false]],
        'outputs' => [['item' => 'iron-sword']],
        'skills' => ['smithing' => 3],
        'workshop' => 'forge',
        'minutes' => 30,
    ],
]]);

$crafter = new LarpCrafter($book, $inventory, new InMemoryJobStore(), $dispatcher, $clock);
$skills = Skills::of(['smithing' => 3]);                         // read from the character sheet
$job = $crafter->start($character, 'iron-sword', 'craft-81f2', $skills, CraftingContext::onField('forge'));
$job->readyAt;                                                   // thirty minutes of game time later
$finished = $crafter->collect('craft-81f2');                     // the sword is given, once
$cards = $itemCards->issue($finished, ['iron-sword' => ['metal', 'weapon']]);
```

## Prérequis

PHP 8.5 ou une version plus récente ; `tilttek/crafting` pour le livre de recettes et l'inventaire, `phil/resource`
pour les détenteurs, `psr/clock` et `psr/event-dispatcher`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
