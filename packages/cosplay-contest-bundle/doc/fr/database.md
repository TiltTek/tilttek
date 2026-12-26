# Base de données

Le bundle associe lui-même ses entités : `doctrine:migrations:diff` écrit les tables.

| Table | Ce qu'est une ligne |
|---|---|
| `tilttek_cosplay_contest_contest` | Un concours, ses dates, son ordre de passage et ses prix. |
| `tilttek_cosplay_contest_division` | Une division, à sa position. |
| `tilttek_cosplay_contest_entry` | Une inscription ; sa séquence est l'ordre de la liste d'attente. |
| `tilttek_cosplay_contest_contestant` | Une personne d'une inscription. |
| `tilttek_cosplay_contest_judge` | Un juge d'une division. |
| `tilttek_cosplay_contest_score` | Les notes qu'un juge a données à une inscription. |
| `tilttek_cosplay_contest_recusal` | Une inscription qu'un juge laisse aux autres. |
| `tilttek_cosplay_contest_vote` | Le vote d'un badge, sous un hachage à clé. |

Les dates sont gardées en UTC. Sur MySQL et MariaDB, les identifiants ont une collation binaire, puisque `Alix` et `alix`
sont deux membres.

## Plusieurs écritures à la fois

Un changement d'un concours écrit d'abord sa ligne, ce qui la verrouille, puis lit le concours et le change. Deux
inscriptions envoyées pour la dernière place passent donc l'une après l'autre. Les votes ne prennent aucun verrou : leur clé
primaire refuse un second vote d'un badge.

Sur MySQL, quand votre application appelle `Registry` dans sa propre transaction, n'y lisez rien avant : son instantané
serait plus vieux que le verrou.
