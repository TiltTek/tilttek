<!-- phil-dev source-sha256=f1a658d19a1586cd89547ec3698626c1253ce09c82b0326c249d6cd81566ae79 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/random-character` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

### Ajouté

- `PointBuy` et la méthode `point-buy` : des valeurs d'attributs achetées avec un budget de points, un pas à la fois,
  selon le coût total de chaque valeur. `spent()` et `left()` disent ce que des valeurs coûtent et les points qui
  restent, car un tirage peut en laisser.
- `Stats::$minimumTotal`, pour les méthodes lancées : des lancers dont la somme est plus basse sont tous refaits, jusqu'à
  1 000 fois.
- Les champs `minimum-total`, `budget` et `costs` des statistiques, dans les documents du format
  `tilttek-random-character/1`. Les documents écrits avant se lisent comme avant ; la version 0.2 refuse les nouveaux
  champs.

### Modifié

- `StatMethod` a un quatrième cas, `PointBuy` : un `match` d'une application sur cette énumération doit le prévoir.
- Exige `tilttek/generator` 0.4, la version mineure publiée le 2026-12-31, et aucune plus ancienne.

### Corrigé

- Un système dont un attribut a une clé faite de chiffres seulement, comme `1`, donne un personnage au lieu de lever une
  `TypeError`, et `CharacterSheet\SheetFiller` garde cette clé.

## 0.2.2-alpha - 2026-12-26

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
