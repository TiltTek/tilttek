<!-- phil-dev source-sha256=e62368848765467ebadd2e6a4aa69de0f4a57c4a5a6ff64d3eb6b09d5ce75ab3 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/random-character` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.2-alpha.

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.
- Exige `tilttek/generator` 0.3.0-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.1-alpha - 2026-12-22

### Sécurité

- Exige `tilttek/generator` 0.2.6-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.0-alpha - 2026-12-08

### Sécurité

- Exige `tilttek/rpg-systems` 0.1.1-alpha, qui n'accepte plus les versions de `phil/url` antérieures à son correctif de
  sécurité ; les versions antérieures ne sont plus acceptées.

### Ajouté

- `CharacterSheet\SheetFiller`, une intégration facultative avec `tilttek/character-sheet`, désormais suggéré et requis
  en développement : une nouvelle fiche du système du personnage créée avec ses valeurs d'attributs, les valeurs par
  défaut données pour les attributs que les règles de création ne remplissent pas, et le nom donné ou le texte de son
  champ de nom.

## 0.1.1-alpha - 2026-12-01

### Sécurité

- Exige `tilttek/generator` 0.2.4-alpha, qui exige `twig/twig` 3.31.1 ou plus récent, dont le bac à sable vérifie la
  politique en plus d'endroits ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-27

### Ajouté

- `CreationRules`, `Stats`, `StatMethod`, `Field` et `FieldKind` : les règles de création d'un système, avec jusqu'à 32
  attributs remplis chacun par un jet, par une série tirée ou par une série fixe distribuée au hasard, et jusqu'à 64
  champs tirés d'un générateur de `tilttek/generator` ou lancés avec `tilttek/dice`, jusqu'à 16 valeurs chacun, uniques
  sur demande.
- Des générateurs nommés par les champs précédents : `names.{lineage}` et `names.{lineage.key}`, vérifiés quand les
  règles sont construites et quand le personnage est tiré.
- `RulesCatalogue` : jusqu'à 1 000 règles, par clé et par système.
- `CharacterRoller` : des règles vérifiées par rapport aux systèmes de `tilttek/rpg-systems` et aux générateurs, chaque
  problème listé ; des personnages tirés dans les bornes des attributs du système, à partir d'un germe donné ou tiré,
  chaque partie à partir d'un germe qui lui est propre.
- `RandomCharacter` : le personnage avec son germe, ses attributions chacune une fois, et ses modifications marquées par
  valeur.
- `Contract\CharacterObserver` et `Event\CharacterRolled` : chaque tirage annoncé par les clés des règles et du système.
- `Format\RulesReader` et `Format\Syntax` : les documents YAML et JSON du format `tilttek-random-character/1`, chaque
  refus à sa place.
- Des exceptions sous une seule interface `RandomCharacterException`.
- L'exemple `examples/lanterns.yaml` et ses tables, une cible de fuzzing du lecteur et des bancs d'essai d'un tirage.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
