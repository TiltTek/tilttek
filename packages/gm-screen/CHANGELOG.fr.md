<!-- phil-dev source-sha256=8f7bc5a050a88bc91c196ca89fcd24433a33689d80f19e3d456943bc19a274f9 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/gm-screen` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.2-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/conditions` 0.3.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/reference-tables` 0.2.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Modifié

- Accepte `tilttek/conditions` 0.3.
- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

## 0.1.1-alpha - 2026-12-22

### Modifié

- Exige `tilttek/reference-tables` 0.2, la version mineure publiée le 2026-12-18, et aucune plus ancienne.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `Screen` : l'écran d'un meneur de jeu pour une campagne, par identifiants — son titre et jusqu'à 48 panneaux, chaque
  clé une fois —, vérifié comme un tout, chaque changement renvoyant une nouvelle valeur.
- `Panel` et `PanelKind` : un panneau trouvé par sa clé, de règles jamais vides, de note libre, de 1 à 64 tables de
  référence ou de 1 à 64 états nommés par leurs clés, chacun une fois ; des textes de 20 000 caractères, en UTF-8
  valide, sans espaces aux extrémités, sans caractères de contrôle dans un titre ni forçages de direction nulle part.
- `Placement` et `Side` : un panneau placé avant ou après un autre par sa clé ; `Screen::ordered()` montre les panneaux
  sans placement dans l'ordre donné, chacun avec les panneaux placés à côté de lui dans l'ordre donné, en temps linéaire
  ; un placement qui nomme le panneau lui-même ou un panneau absent de l'écran, et des placements qui bouclent, sont
  refusés.
- `GmScreens` : créer, changer en entier par le meneur de jeu — la campagne et le meneur de jeu gardés —, ajouter,
  changer sur place, placer ailleurs et retirer un panneau, transmettre, supprimer, et lire un écran ou ceux d'une
  campagne, jusqu'à 1000 ; un changement qui laisse l'écran tel qu'il était ne garde et n'annonce rien ; il ne garde
  aucun état entre les appels.
- `Contract\TableIndex` et `Contract\ConditionIndex` : les tables et les états qu'un panneau peut nommer, vérifiés quand
  un panneau les nomme pour la première fois, si bien qu'une entrée disparue plus tard de son catalogue ne bloque rien ;
  `UnknownReference` nomme le panneau, la sorte et l'entrée.
- `Adapter\ReferenceTablesIndex` et `Adapter\ConditionsIndex` : les index sur un `TableCatalogue` de
  `tilttek/reference-tables` et un `ConditionCatalogue` de `tilttek/conditions`.
- `View\ScreenView` et `View\PanelView` : l'écran tel que son meneur de jeu le voit, les panneaux dans l'ordre affiché
  avec les entrées que leur index n'a plus, et `toArray()` pour une page.
- Les événements `ScreenCreated`, `ScreenChanged`, `PanelAdded`, `PanelChanged`, `PanelMoved`, `PanelRemoved`,
  `ScreenHandedOver` et `ScreenDeleted`, par identifiants seulement, annoncés une fois à un `Contract\ScreenObserver`.
- `Contract\ScreenStore`, gardé à une version, supprimé à une version et lu par campagne, et `Store\InMemoryScreenStore`
  pour les tests.
- Les exceptions `InvalidScreen`, `UnknownReference`, `ScreenRefused`, `ScreenNotFound` et `ScreenConflict`, sous
  `GmScreenException`.
- Des bancs d'essai du plus grand écran : vu, un panneau placé ailleurs, une vérification en entier.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
