<!-- phil-dev source-sha256=a567e522b057f67b610f8eaabdb2eb6215395df91720fb9c3c4f8b9e45e3d8bf -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/relationships` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `Party` et `PartyKind` : un personnage ou un PNJ d'une campagne, avec les secrets de tilttek/player-knowledge qui le
  cachent ; `updateParty()` refuse, d'après sa `version`, celui d'une page lue avant que quelqu'un d'autre le change.
- `Direction`, `Attitude`, `Change` et `Relationship` : un lien, orienté ou réciproque, avec une étiquette et un degré
  de -3 à +3, et chaque changement depuis son début, daté, avec son membre, sa séance et sa note ; `attitudeAt()` lit
  l'attitude à un moment, et `fromHistory()` relit un lien gardé.
- `Relationships` : ajouter, modifier et retirer un personnage, ses liens partant avec lui ; commencer, changer et finir
  un lien, deux personnages ayant un lien réciproque ou un lien orienté dans chaque sens ; `replaceSecrets()` cache ou
  montre un lien après son début, son historique gardé ; `attitude()` ce qu'un personnage ressent envers un autre ; 2 000
  personnages par campagne.
- `Visibility` : un personnage vu une fois chacun de ses secrets connu ; un lien vu au niveau le plus restreint de ses
  deux bouts, et de ses propres secrets.
- `Relationships::explore()`, `Graph` et `Edge` : le graphe autour d'un personnage, à un, deux ou trois liens, tel
  qu'un lecteur peut le voir, maintenant ou à un moment, 200 personnages au plus ; les éléments d'un graphe
  Cytoscape.js ; une cible de fuzz.
- `Relationships::exploreCampaign()` : le graphe de chaque lien d'une campagne, sans personnage de départ, caché à un
  lecteur comme dans `explore()` ; 200 personnages par défaut, 2 000 au plus. `Graph::$root` vaut alors null.
- `Contract\RelationshipStoreInterface` et `Store\InMemoryRelationshipStore` : un changement qui ne suit pas
  l'historique gardé, un second lien entre deux personnages, ou un lien dont un bout a été retiré entre-temps est
  refusé, pour que deux écritures à la fois ne perdent aucun changement d'un lien.
- `Exception\RelationshipsExceptionInterface`, `Exception\InvalidRelationship`, `Exception\RelationshipConflict`,
  `Exception\PartyNotFound` et `Exception\RelationshipNotFound`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
