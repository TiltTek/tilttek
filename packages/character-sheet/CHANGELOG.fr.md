<!-- phil-dev source-sha256=2dd3509de99aa6164a92e45996841071227bebc748c03e59f578aaf8344a7140 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/character-sheet` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.3-alpha.

### Corrigé

- Un attribut dont la clé est faite de chiffres seulement, comme `1`, est gardé sous sa clé : créer une feuille de son
  système levait une `TypeError`, et en changer ou en calculer une perdait la clé.

### Modifié

- La documentation montre les classes qui relient une feuille à `tilttek/conditions`, à `tilttek/inventory` et à
  `tilttek/random-character`, au lieu du même travail fait à la main.

## 0.1.2-alpha - 2026-12-26

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-08

### Sécurité

- Exige `tilttek/rpg-systems` 0.1.1-alpha, qui n'accepte plus les versions de `phil/url` antérieures à son correctif de
  sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-29

### Ajouté

- `Formula` : une formule en nombres entiers faite de nombres, de noms, de `+`, `-`, `*`, `/` arrondi à l'entier
  inférieur, de signes, de parenthèses et des fonctions `abs`, `min`, `max` et `clamp` ; 256 octets, 16 niveaux
  d'imbrication et 64 opérandes au plus, chaque valeur lue ou atteinte entre -1 000 000 000 000 et 1 000 000 000 000,
  refusée plutôt que ramenée dans l'intervalle ; ses noms, sa valeur et son texte canonique, jamais plus long que le
  texte lu.
- `SheetRules` : les règles d'un système de jeu de `tilttek/rpg-systems`, jusqu'à 200 valeurs dérivées dont les formules
  lisent le niveau, les attributs, les autres valeurs dérivées et `gear.<stat>`, ordonnées pour que chacune vienne après
  celles qu'elle lit, refusées en boucle ou quand elles lisent un nom inconnu ; jusqu'à 32 réserves ; un niveau le plus
  haut de 1 à 1 000.
- `Contract\RuleBook` et `Rules\StaticRuleBook` : les règles de chaque système qu'une application connaît.
- `CharacterSheet` et `Item` : une feuille gardée par son propriétaire hors de toute campagne, avec jusqu'à 64
  attributs, un niveau, jusqu'à 500 objets — chacun avec une quantité, équipé ou non, donnant à jusqu'à 16
  statistiques —, les charges dépensées de chaque réserve, et les champs de jusqu'à 32 campagnes, 64 chacune, textes,
  nombres entiers ou booléens ; bornée et vérifiée, comparée strictement.
- `SheetCalculator`, `View\ComputedSheet` et `View\Pool` : une feuille calculée par ses règles, avec des ajustements à
  ses attributs comptés avant que quoi que ce soit soit dérivé, chaque valeur par le nom sous lequel une formule la lit,
  comme la lisent `tilttek/conditions` et la capacité de charge d'un inventaire.
- `CharacterSheets` : une feuille créée avec chaque attribut de son système dans ses bornes ; renommée ; un attribut ou
  le niveau fixé dans les règles ; des objets ajoutés, équipés et retirés ; 1 à 1 000 charges dépensées ou rétablies à
  la fois, jamais plus qu'il n'en reste ; des campagnes jointes et quittées, les champs d'une campagne fixés et effacés
  avec elle ; une feuille effacée ; un changement qui ne change rien ne garde rien et n'informe de rien ; aucun état
  gardé entre les appels.
- Les événements `SheetCreated`, `SheetChanged`, `CampaignJoined`, `CampaignLeft` et `SheetDeleted`, par identifiants
  seulement, communiqués une fois à un `Contract\SheetObserver`.
- `Contract\SheetStore`, gardé à une version, et `Store\InMemorySheetStore` pour les tests.
- Les exceptions `InvalidSheet`, `InvalidFormula`, `SheetRefused`, `SheetNotFound` et `SheetConflict`, sous
  `CharacterSheetException`.
- Une cible de fuzzing des formules, et un banc d'essai d'une feuille complète, des règles d'un système et d'une
  formule.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
