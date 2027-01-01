<!-- phil-dev source-sha256=09e96faa05208d0bb6d2b2a363fac087233b297d8ee1887cb7ba4af4bc0d964d -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/looking-for-group-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Sécurité

- Exige `phil/matchmaking-bundle` 0.2.1-alpha, sa dernière version de sécurité ; les versions antérieures ne
  sont plus acceptées.

## 0.2.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène `template` à `utf8mb4_bin` et garde chaque ligne. Voir [Mise à niveau depuis la
0.1](doc/fr/configuration.md#mise-à-niveau-depuis-la-01). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Sur MySQL et MariaDB, le `template` d'une annonce prend la collation `utf8mb4_bin` des autres clés : deux gabarits
  dont les clés diffèrent par la casse sont deux dans la base comme ils le sont en PHP.

## 0.1.0-alpha - 2026-12-26

### Ajouté

- `TilttekLookingForGroupBundle` et sa configuration `tilttek_looking_for_group` : le magasin, « doctrine » (par
  défaut), « service » ou « memory », sa connexion et son préfixe de tables, la `safety_tool_policy` et les
  `message_retention_days`.
- `Application\LookingForGroup` : trouver des joueurs, ou une table, comme
  jumelage de `phil/matchmaking-bundle` ; `post()`, `postFromTemplate()` et `edit()` gardent ensemble les critères d'une
  annonce et ses détails et refusent un système que l'application ne connaît pas ; `search()` par type, système,
  langue, lieu, places, débutants, outils de sécurité, format et gabarit, puis par minutes de la semaine partagées, en
  lisant d'un coup les détails de chaque annonce trouvée ; `onboard()` et `requestTable()` ; `otherTablesOf()` ;
  `campaigns()`, `apply()` et `applicationMessage()` ; `suggestsSafetyTool()`.
- `LookingForGroup::withdraw()`, qui retire une réponse avec son message, et `forget()`, qui supprime les détails d'une
  annonce et les messages de ses candidatures.
- `Domain\TableMatches`, ce que rend chaque recherche : les annonces trouvées, et `$partial` quand une annonce plus
  ancienne qui convient peut manquer.
- `Application\PostRecords` : à qui sont les détails et les messages, et quand ils partent. Un message est supprimé quand
  sa candidature est refusée, échue ou terminée ; la commande `tilttek:looking-for-group:purge` supprime les messages
  au-delà de leur conservation et les détails des annonces qui n'existent plus.
- L'export et l'effacement de ce qu'un membre a écrit, par `phil/privacy-bundle` quand il est installé.
- `Domain\Contract\UnitOfWork` : avec le magasin « doctrine », une annonce et ses détails, ou une réponse et son message,
  sont écrits dans une même transaction. Le message est écrit avant la réponse, pour qu'aucune mise en contact ne soit
  annoncée sans lui ; un identifiant de réponse pris par une autre candidature est refusé, même quand deux arrivent au
  même instant.
- `Domain\TableSearch`, `Domain\TableMatch` et `Domain\OnboardingAnswers`.
- Le magasin « doctrine » : `Infrastructure\Doctrine\DbalTableDetails` et
  `Infrastructure\Doctrine\DbalApplicationMessages` dans des tables de `Infrastructure\Doctrine\LookingForGroupTables`
  sous `table_prefix` (`tilttek_lfg_` par défaut), clés en `utf8mb4_bin` sous MySQL ;
  `Infrastructure\Doctrine\LookingForGroupSchemaListener` pour les migrations ; `Domain\Exception\StoredRowUnreadable`
  pour une rangée que le bundle n'a pas écrite ; `Infrastructure\Doctrine\DbalRecordLedger`, qui a écrit chacun et
  quand, dans une troisième table.
- Une cible de fuzz sur ce qu'un formulaire de recherche remet au bundle, et des bancs d'essai d'une recherche
  parmi 1 000 annonces et d'une purge de 10 000 messages.
- La recette Flex, et la documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`, chacun avec son jumeau français à côté.
