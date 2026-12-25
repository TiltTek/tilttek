<!-- phil-dev source-sha256=4340792940df99ffc83da5ea50a5399f44b70766c662a04cb23849c7228c4c19 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/inventory` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.1-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.3.0-alpha - 2026-12-18

### Ajouté

- Les objets cachés : `Item::$hidden` et `Item::withHidden()`, `Inventories::add(..., hidden: true)`, `hide()` et
  `reveal()`, journalisés et annoncés comme `Change::Hidden` et `Change::Revealed`. Un objet caché le reste quand il se
  déplace, se divise, est équipé ou est transféré.
- Les vues publiques, pour qui ne peut pas voir ce qui est caché : `publicItems()`, `publicItemsAt()`, `publicLoad()`,
  `publicLoads()` et `publicFill()`, qui omettent les objets cachés et tout ce que contient un contenant caché.

### Sécurité

- Un total public ne trahit jamais un objet caché : la charge publique compte son total, son palier et sa marge sans
  les objets cachés, un porteur qui ne porte que des objets cachés n'a pas de charge publique, et le remplissage public
  d'un contenant caché est refusé comme s'il n'existait pas. Les vues complètes, `load()`, `loads()` et `fill()`, les
  comptent toujours, comme le font les règles de port.

## 0.2.0-alpha - 2026-12-08

### Ajouté

- `CharacterSheet\SheetGear`, une intégration facultative avec `tilttek/character-sheet`, désormais suggéré et requis
  en développement : ce qu'un porteur a équipé dans un inventaire, avec les bonus que l'application donne à chaque clé
  d'objet, comme objets équipés de sa fiche sous `inventory.` suivi de la clé, qui donnent aux statistiques que ses
  formules lisent sous `gear.<stat>` ; mis sur une fiche après ses propres objets, à la place de ceux qu'un appel
  précédent y a mis.
- `CharacterSheet\SheetCapacity`, un `Contract\CarrierCapacity` de la même intégration : la capacité de chaque porteur
  lue dans une valeur de sa fiche, la valeur dérivée `carry` par défaut, par la fiche que l'application donne à chaque
  porteur ; la capacité par défaut des règles pour un porteur sans fiche, dont la fiche est introuvable ou sans règles,
  ou ne calcule pas cette valeur.

## 0.1.0-alpha - 2026-11-27

### Ajouté

- `Inventory` : un inventaire sous la référence de l'application, pour un propriétaire — un personnage ou un groupe —,
  avec un nom de 1 à 100 caractères et la clé de son système de jeu, ou aucune.
- `Inventories` : ouvrir, renommer, changer le système et fermer un inventaire ; lire les inventaires d'un propriétaire,
  les objets et les objets à un endroit ; effacer une référence de chaque inventaire et de chaque journal. L'application
  décide qui peut agir et passe la référence de celui qui agit, que portent le journal et les événements.
- `Item` et `Burden` : des objets sous des clés, une quantité de 1 à 1 000 000, le poids d'une unité dans l'unité
  entière du système et les emplacements d'une pile, pour qu'un même objet serve aux systèmes qui comptent le poids et à
  ceux qui comptent les emplacements ; ajouter, augmenter, diminuer et retirer.
- `Place` : la réserve, un porteur sous la référence de l'application, ou un contenant du même inventaire, écrit et relu
  sous forme de texte.
- `Container` et `Fill` : des contenants bornés en poids et en emplacements, imbriqués jusqu'à une profondeur bornée,
  jamais en eux-mêmes, dont le contenu peut ne rien peser ; ce qu'un contenant tient par rapport à ses bornes.
- Déplacer un objet en entier ou une partie d'une pile sous une nouvelle clé, un contenant avec ce qu'il tient ; équiper
  ce qu'un porteur tient directement ; transférer un objet ou une partie d'une pile vers un autre inventaire.
- `CarryRules`, `LoadBand`, `Measure` et `Load` : les règles de port d'un système — poids ou emplacements, 1 à 10
  tranches de charge en fractions exactes de la capacité du porteur, refus au-delà de la capacité ou non — et la charge
  de chaque porteur, en nombres entiers.
- `LogEntry` : le journal de chaque changement — objet, unités, d'où vers où, qui, pourquoi, quand —, les plus récents
  gardés dans une borne et lus du plus récent au plus ancien.
- `Limits` : les inventaires par propriétaire, les objets par inventaire, la profondeur des contenants et les entrées de
  journal par inventaire, par défaut 20, 1000, 4 et 1000.
- `Contract\InventoryStore`, avec `Store\InMemoryInventoryStore`.
- `Contract\RuleBook` et `Contract\CarrierCapacity`, avec `Rules\StaticRuleBook` et `Rules\DefaultCapacity`.
- `Contract\InventoryObserver`, averti par `InventoryChanged` avec son `Change`, identifiants seulement.
- Des exceptions sous une seule interface `InventoryException` : `InventoryRefused` avec son `Refusal`,
  `UnknownInventory` et `InvalidInventory`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
