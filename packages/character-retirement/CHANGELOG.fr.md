<!-- phil-dev source-sha256=3997be1ade606641c1883e3c93f148f4b7212dac75957656c580efb5422ccb5e -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/character-retirement` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.3-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/character-sheet` 0.1.2-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.2-alpha - 2026-12-22

### Sécurité

- Le refus de mettre fin à un personnage déjà terminé ne nomme plus la campagne où il s'est terminé, qui peut être celle
  d'une autre table.

## 0.1.1-alpha - 2026-12-08

### Sécurité

- Exige `tilttek/character-sheet` 0.1.1-alpha, qui n'accepte plus les versions de `tilttek/rpg-systems` antérieures à
  son correctif de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-29

### Ajouté

- `FrozenSheet` : une fiche de `tilttek/character-sheet` figée telle qu'elle était, calculée par ses règles — nom,
  système, niveau, attributs, valeurs dérivées, charges restantes de chaque réserve, objets avec leur quantité, champs
  de la campagne —, dans les bornes de ce paquet ; écrite en valeurs simples pour une colonne JSON et relue avec chaque
  clé, chaque type et chaque borne vérifiés.
- `Ending`, `Fate` et `Visibility` : la fin de l'histoire d'un personnage dans une campagne — retraite, mort ou perte —,
  datée, lors d'une session, avec une cause de 1 à 500 caractères et une épitaphe de 1 à 1 000, privée pour son
  propriétaire et le maître de jeu par défaut, partagée avec la campagne ou le public, ouverte jusqu'au retour de son
  personnage, gardée à une version.
- `CharacterEndings` : un personnage terminé dans une campagne que sa fiche a rejointe, une fois à la fois, 50 fois au
  plus, 5 000 fins par campagne ; sa fin ouverte ; son historique par date ; cause et épitaphe définies ou effacées ;
  partagée ; ramenée pas avant sa fin, hors du mémorial et de nouveau en jeu ; une fin retirée ; toutes les fins d'une
  fiche ou d'un propriétaire oubliées ; un changement qui ne change rien ne garde et ne signale rien ; aucune
  récompense pour une fin ; aucun état gardé entre les appels.
- `Viewer` et le mémorial : les fins ouvertes d'une campagne que le maître de jeu, un membre ou une personne extérieure
  lit, la plus récente d'abord, par pages de 1 à 200, et leur nombre.
- Les événements `CharacterEnded`, `EndingChanged`, `CharacterReturned` et `EndingRemoved`, par identifiants
  seulement, signalés une seule fois à un `Contract\EndingObserverInterface`.
- `Contract\EndingStoreInterface`, des fins gardées à une version avec une seule ouverte par fiche, et
  `Store\InMemoryEndingStore` pour les tests.
- Les exceptions `InvalidEnding`, `EndingRefused`, `EndingNotFound` et `EndingConflict`, sous
  `CharacterRetirementExceptionInterface`.
- Une cible de fuzzing des fiches figées relues, et un banc d'essai d'une page du mémorial, d'un figement et d'une
  lecture.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
