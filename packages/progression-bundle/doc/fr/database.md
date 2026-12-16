<!-- phil-dev source-sha256=5caeefe2cc44debf4cc54d380c6de34313dd2cae781130413701776c74ddfa33 -->
# Base de données

| Table | Une ligne par | Clé | Contenu |
|---|---|---|---|
| `tilttek_progression_gain` | piste, règle et activité | `track, rule_name, activity` | le sujet, le membre, le montant, le moment, la saison, si son annonce a été donnée |
| `tilttek_progression_milestone` | sujet, piste, jalon et saison | `subject, track, milestone, season` | le membre, le moment, l'activité, si son annonce a été donnée |
| `tilttek_progression_streak_gesture` | série et activité | `streak, activity` | le membre, l'unité, le moment |
| `tilttek_progression_streak_freeze` | membre, série et unité | `member, streak, unit` | — |
| `tilttek_progression_streak_state` | membre et série | `member, streak` | les séries en cours et meilleure, le début de la série, la dernière unité active, le fuseau horaire et l'heure de début du dernier geste |
| `tilttek_progression_streak_pause` | membre, série et unité | `member, streak, unit` | — |
| `tilttek_progression_streak_excuse` | excuse | `excuse_key` | le début et la fin, les séries qu'elle nomme en liste JSON, vide pour toutes |
| `tilttek_progression_shared_streak` | série partagée | `share_key` | la série, celui qui invite, celui qui est invité, quand elle a été proposée et acceptée (nulle d'ici là) |
| `tilttek_progression_streak_reminder` | membre et série | `member, streak` | l'heure du rappel, en minutes après minuit, et la dernière unité pour laquelle il a été donné |

`ProgressionSchemaListener` ajoute les tables au schéma que génère l'ORM pour la connexion configurée. Ainsi,
`doctrine:migrations:diff` écrit leur migration et `doctrine:schema:validate` ne demande pas de les supprimer. Une
application qui a déjà les cinq premières tables reçoit les quatre autres du même diff.

Les gains, les jalons, les gestes, les unités gelées et en pause, les excuses et les séries partagées sont insérés par
une instruction qui n'écrit rien quand la ligne existe : `ON CONFLICT DO NOTHING` sur PostgreSQL, `INSERT IGNORE` sur
MySQL et MariaDB, `INSERT OR IGNORE` sur SQLite ; ailleurs, une insertion simple, dont la violation d'unicité parvient à
l'appelant. Une activité compte ainsi une seule fois, même quand deux processus l'écrivent. Les totaux sont des sommes,
jamais des champs. La colonne `delivered` des gains et des jalons est vraie par défaut, pour les lignes écrites avant
elle, fausse à l'insertion, et passée à vraie par une mise à jour conditionnelle une fois l'événement réparti. La
colonne `day_start` des états, en minutes après minuit, vaut 0 par défaut, pour les lignes écrites avant elle. Les dates
sont écrites en UTC, à la seconde ; les unités sont des numéros de jour ou de semaine.
