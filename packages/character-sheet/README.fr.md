<!-- phil-dev source-sha256=108deea81be578c51d5848274b3e0d3832ddf457dd8898c928dda449ce75c828 -->
# tilttek/character-sheet

**Des feuilles de personnage qui connaissent leur système de jeu : des attributs dans ses bornes, des valeurs calculées
par des formules bornées, de l'équipement, des charges et des champs propres à chaque campagne.**

tilttek/character-sheet garde un personnage comme son système de jeu le décrit. Le système vient de
`tilttek/rpg-systems` : la feuille tient une valeur pour chacun de ses attributs, dans les bornes que fixe le système —
la Force de 1 à 20 —, et les règles du système disent ce qui en est calculé.

- **Des valeurs calculées.** Les règles d'un système dérivent des valeurs par des formules — `(str - 10) / 2`,
  `10 + dex_mod + gear.armour`, `max(1, (8 + con_mod) * level)` — : des nombres entiers, `+`, `-`, `*`, `/` arrondi à
  l'entier inférieur, des parenthèses, `abs`, `min`, `max` et `clamp`. Une formule ne contient ni boucle ni appel hors
  de ceux-là, donc elle se termine toujours ; elle est bornée en longueur, en profondeur et en valeurs, et les règles
  refusent une formule qui lit un nom qu'elles ne tiennent pas ou qui dépend d'elle-même.
- **De l'équipement.** Des objets avec une quantité, équipés ou non ; un objet équipé donne aux statistiques que les
  formules lisent sous les noms `gear.armour` et `gear.stealth`.
- **Des charges.** Une valeur dérivée peut être une réserve où un personnage puise — les utilisations d'une capacité,
  les emplacements de sorts, les points de vie —, dépensée et rétablie, sans jamais tomber sous 0 charge restante.
- **Portable.** Une feuille appartient à son propriétaire hors de toute campagne ; elle rejoint des campagnes, dont
  chacune y garde des champs propres — une faction, un nombre de jours de repos —, effacés quand la feuille quitte la
  campagne.
- **Des ajustements.** Une feuille est calculée avec des ajustements à ses attributs — ce qu'un état ou un sort change
  pour un temps — comptés avant que quoi que ce soit soit dérivé. `tilttek/conditions` lit les valeurs calculées comme
  les statistiques d'un personnage, et la capacité de charge d'un inventaire les lit aussi.

Les faits d'une feuille — créée, modifiée, jointe à une campagne, quittée, effacée — vont à un observateur, chacun une
seule fois, par identifiants seulement.

C'est une simple bibliothèque PHP : un service, des objets-valeurs, des ports et un magasin gardé en mémoire pour les
tests. Sa seule dépendance est `tilttek/rpg-systems`, qui décrit les systèmes de jeu.

## État

| Partie | État |
|---|---|
| `Formula` : les formules bornées des règles, lues, calculées et réécrites sous forme canonique | Implémenté et testé |
| `SheetRules`, `Rules\StaticRuleBook` : les valeurs dérivées et les réserves d'un système, ordonnées pour que chacune vienne après ce qu'elle lit | Implémenté et testé |
| `CharacterSheet`, `Item` : une feuille, son équipement, ses charges dépensées et ses champs de campagne, bornés et vérifiés | Implémenté et testé |
| `SheetCalculator`, `View\ComputedSheet`, `View\Pool` : une feuille calculée par ses règles, avec des ajustements | Implémenté et testé |
| `CharacterSheets` : créer, renommer, fixer les attributs et le niveau, l'équipement, les charges, les campagnes et leurs champs, effacer | Implémenté et testé |
| `Store\InMemorySheetStore` : le magasin des tests | Implémenté et testé |
| La création guidée et la montée de niveau pas à pas, un bundle Symfony avec son magasin Doctrine et ses formulaires | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Feuilles](doc/fr/sheets.md) | Les feuilles, leurs règles, l'équipement, les charges, les campagnes, les ajustements, et leur lecture par d'autres outils. |
| [Formules](doc/fr/formulas.md) | Ce que contient une formule, comment elle se calcule, ses bornes et son texte canonique. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, le livre de règles, l'observateur et ses événements, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `CharacterSheetException` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque, sa cible de fuzzing et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\Rules\StaticRuleBook;
use Tilttek\CharacterSheet\SheetRules;

$rules = new SheetRules($lanterns, [                       // a GameSystem of tilttek/rpg-systems
    'str_mod' => '(str - 10) / 2',
    'dex_mod' => '(dex - 10) / 2',
    'defence' => '10 + dex_mod + gear.armour',
    'ki' => 'level',
], pools: ['ki'], maxLevel: 10);

$sheets = new CharacterSheets($store, new StaticRuleBook($rules), $observer);

$sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 14, 'dex' => 12, 'con' => 10], level: 3);
$sheets->putItem('sheet-1', new Item('mail', 'Chain mail', equipped: true, bonuses: ['armour' => 5]));
$sheets->spend('sheet-1', 'ki');
$sheets->join('sheet-1', 'campaign-7');
$sheets->setField('sheet-1', 'campaign-7', 'faction', 'Lamplighters');

$sheets->compute('sheet-1')->toArray();                    // defence 16, ki 2 of 3 left
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `tilttek/rpg-systems` 0.1.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
