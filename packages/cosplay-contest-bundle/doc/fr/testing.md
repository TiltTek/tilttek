# Tests

## Les tests du paquet

Le bundle n'a pas encore de tests : ils viennent avant sa première version.

## Tester vos services

Employez une base SQLite en mémoire : l'outil de schéma de l'ORM fait les tables.

- `ContestAccess` : un visiteur reçoit `null` de `member()`, deux comptes ne partagent jamais un identifiant, et
  `organizes()` refuse un membre qui n'organise qu'un autre concours.
- `ContestantDirectory` : `companions()` laisse de côté un compte fermé et qui n'a pas accepté d'être trouvé ; `names()` ne
  donne jamais une adresse courriel.
- `BadgeReader` : un code modifié donne `null`, et deux codes d'un même badge donnent le même identifiant.
- `MusicLibrary` : deux fichiers ne partagent jamais une référence, et `forget()` accepte un fichier déjà parti.
