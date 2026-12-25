<!-- phil-dev source-sha256=faa5c1698c7836b1009e52c0155bd3842e4f001ade7d42219d0ff53b90ff0b9b -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\SchedulerException` : interceptez-la pour les intercepter toutes.

| Exception | Levée quand |
|---|---|
| `Exception\InvalidSchedule` | Une valeur sort de sa forme ou de ses bornes : un identifiant, les joueurs, les minutes, le quorum, le préavis, le rappel, une version, les réponses, les dates d'une proposition, une limite, un nombre, les jours d'un report, le plafond, une fenêtre qui finit avant de commencer, une fenêtre de rappels de plus de 31 jours, ou une lecture qui reprend après une séance donnée sans son début. |
| `Exception\ScheduleRefused` | Le planificateur n'autorise pas le changement : une nouvelle série n'est pas à la version 0 ou a l'identifiant d'une série gardée, le membre n'est pas le maître de jeu de la série, un changement déplace une série vers une autre campagne, un nouveau joueur est le remplaçant d'une séance à venir, un début est passé, une séance de la série existe ou commence déjà à ce début, la séance n'est pas planifiée ou a commencé, un report déplacerait plus de 100 séances ou en mettrait deux au même moment, une séance est tenue avant son début ou par quelqu'un qui ne la dirige pas et ne dirige pas sa série, un remplaçant est un joueur, le membre ne joue pas et ne dirige pas la séance, le membre a atteint le plafond, une séance tenue est remplacée, ou aucun jour n'est libre pour un remplacement. |
| `Exception\ScheduleNotFound` | Aucune série ni aucune séance n'a l'identifiant. |
| `Exception\ScheduleConflict` | La série ou l'une de ses séances a changé depuis sa lecture, ou le changement d'une série n'est pas fait sur la version lue : relisez-la et refaites le changement. |

Une règle que `phil/recurrence` ne peut pas lire lève son `InvalidRule` avant la construction d'une série. Rien n'est
gardé quand la bibliothèque lève une exception, sauf par `plan()`, qui garde chaque séance au fur et à mesure : un
conflit sur l'une laisse gardées celles qui la précèdent, et un nouvel appel continue.

Une exception de l'observateur vient après l'écriture : le changement est gardé, comme le dit
[l'observateur](extension-points.md#lobservateur-et-ses-événements). Relisez la série avant de rappeler `postpone()` :
il déplacerait encore les séances déjà reportées.
