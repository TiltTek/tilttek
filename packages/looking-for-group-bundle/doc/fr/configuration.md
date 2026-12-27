<!-- phil-dev source-sha256=9c03a327efbf7791061f1293cdb775c9bef89b3a02341134b6f66a9e3d297e30 -->
# Configuration

La configuration du bundle vit sous `tilttek_looking_for_group` :

```yaml
# config/packages/tilttek_looking_for_group.yaml
tilttek_looking_for_group:
    store: doctrine
    connection: default
    table_prefix: tilttek_lfg_
    safety_tool_policy: required
    message_retention_days: 90
```

| Option | Par défaut | Ce qu'elle fait |
|---|---|---|
| `enabled` | `true` | Enregistre les services du bundle ; `false` n'en enregistre aucun. |
| `store` | `doctrine` | Où vivent les détails des annonces et les messages des candidatures : `doctrine`, trois tables Doctrine DBAL ; `service`, les services `TableDetailsStore`, `ApplicationMessages` et `RecordLedger` de l'application ; `memory`, pour les tests, vidé quand le noyau est réinitialisé. |
| `connection` | `default` | Avec `doctrine`, la connexion Doctrine DBAL des tables. |
| `table_prefix` | `tilttek_lfg_` | Avec `doctrine`, le préfixe des tables `<prefix>details`, `<prefix>application_message` et `<prefix>ledger` : une lettre minuscule puis jusqu'à 39 lettres minuscules, chiffres ou `_`. |
| `safety_tool_policy` | `recommended` | Si une table nomme un outil de sécurité de `tilttek/table-safety` : `optional`, `recommended` — le formulaire en suggère un — ou `required`, une table sans outil est refusée. |
| `message_retention_days` | `180` | Combien de jours le message d'une candidature est gardé au plus, comptés depuis son envoi, de 30 à 3 650 ; `tilttek:looking-for-group:purge` supprime les plus vieux. |

## Les tables du magasin « doctrine »

| Table | Clé | Contient |
|---|---|---|
| `<prefix>details` | `listing` | Le type, les systèmes, langues et outils de sécurité en JSON, les places, l'indicateur pour débutants, le fuseau et les plages de la semaine en JSON, le format et le gabarit de chaque annonce. |
| `<prefix>application_message` | `response` | Le message de chaque candidature. |
| `<prefix>ledger` | `kind`, `id` | Qui a écrit les détails de chaque annonce et le message de chaque candidature, pour quelle annonce, et quand. |

Avec `doctrine/orm`, `LookingForGroupSchemaListener` les ajoute au schéma que comparent les migrations ; sinon,
`LookingForGroupTables::configure()` les ajoute à un `Schema`. Sous MySQL et MariaDB, les clés sont gardées en
`utf8mb4_bin`, pour que `T-1` et `t-1` restent deux annonces, et le gabarit aussi. Le rôle de l'application a besoin de
`SELECT`, `INSERT`, `UPDATE` et `DELETE` sur les trois tables.

Mettez-les sur la connexion du magasin « doctrine » de `phil/matchmaking-bundle`, dont le défaut est `service` : une
annonce et ses détails, ou une réponse et son message, sont alors écrits dans une même transaction.

## Mise à niveau depuis la 0.1

Sur MySQL et MariaDB, le `template` des détails prend `utf8mb4_bin`, comme les clés le font déjà.
`doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et chaque ligne est gardée ; il
n'y a rien à réparer, un gabarit étant comparé par sa clé exacte en PHP. Sur PostgreSQL et SQLite, il n'y a rien à
exécuter.
