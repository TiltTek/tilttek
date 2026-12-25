<!-- phil-dev source-sha256=f1b4c1a12f3ce51ee666a2e35b9b0ed10d2e60ebe38c2c1473adc04e737b6fa4 -->
# Présence et rappels

## Vient et absent

Un membre répond pour une séance avec `confirm($session, $member)` ou `absent($session, $member)` : un joueur de la
série ou le maître de jeu qui dirige la séance, le remplaçant quand il y en a un. La séance est planifiée et n'a pas
commencé. Répondre de nouveau de la même façon ne change rien ; un membre change sa réponse en donnant l'autre.
Un membre qui quitte la série, ou ne dirige plus la séance, perd sa réponse, et répond de nouveau s'il revient.

| Réponse | Sens |
|---|---|
| aucune | Le membre n'a pas répondu : il compte comme venant pour le quorum. |
| `Reply::Coming` | Il a dit qu'il vient. |
| `Reply::Absent` | Il a dit qu'il est absent au moins le préavis de la série avant la séance. |
| `Reply::AbsentLate` | Il l'a dit après le préavis : enregistré tout de même, pour que le maître de jeu en décide. |

Une absence est en retard quand le moment où elle est annoncée est postérieur au début de la séance moins le préavis ;
annoncée exactement au préavis, elle n'est pas en retard. Le maître de jeu qui dirige la séance dit aussi qu'il est
absent : la séance attend alors un remplaçant, ou son annulation, et l'observateur reçoit `GameMasterAbsent`.

## Le quorum

Les joueurs non absents d'une séance sont comptés par rapport au quorum de la série. Quand une absence les fait passer
sous le quorum, l'observateur reçoit `QuorumLost` ; quand un joueur qui vient les ramène au quorum, `QuorumRestored`.
Chacun est annoncé une fois, au changement. La séance n'est jamais annulée d'elle-même : le maître de jeu décide.

## Le plafond de séances à venir

`SessionScheduler` accepte `maxComing`, de 1 à 100 : le plus grand nombre de séances planifiées commençant après
maintenant auxquelles un membre peut dire qu'il vient, dans toutes les séries. Un membre au plafond est refusé ;
confirmer une séance à laquelle il vient déjà n'est pas compté de nouveau. Seules comptent les séances auxquelles le
membre joue encore ou qu'il dirige : un joueur retiré d'une série, ou un maître de jeu qui l'a confiée à un autre, n'a
plus ses séances comptées contre le plafond ; un remplaçant a celles qu'il dirige. Sans plafond, il n'y a pas de limite.

## Proposer des dates

`propose($series, $candidates, $by)` propose au maître de jeu et aux joueurs de 1 à 20 débuts distincts après
maintenant, pour une première séance ou une séance à ajouter. `proposeReplacement($session, $through, $by, $count = 7)`
propose les jours de demain jusqu'à un moment, à l'heure de la série sur son horloge murale, où aucune autre séance
planifiée de la série ne commence (de 1 à 20, en parcourant au plus 366 jours) pour remplacer une séance planifiée ou
annulée ; une séance tenue n'est pas remplacée. Une séance plus tard le dernier jour prend aussi ce jour. Quand le
changement d'heure saute l'heure de la série, le début de ce jour est une heure plus tard, et les jours suivants gardent
l'heure de la série.

Les deux construisent un `DateProposal`, ses dates les plus anciennes d'abord, le remettent au `Contract\DateProposer`
et le retournent. La réponse revient plus tard : l'application appelle `add()` ou `reschedule()` avec la date choisie,
refusée quand une séance de la série a pris ce début entre-temps : les membres en choisissent une autre.

## Rappels

`reminders($after, $through, $cursor = null)` donne une `ReminderPage` des rappels dus après un moment jusqu'à un autre,
une fenêtre d'au plus 31 jours. Un rappel est dû le nombre d'heures `reminder` de la série avant
une séance planifiée ; une série sans rappel n'en a aucun. Chaque `Reminder` nomme la série, la séance, son début, le
moment où le rappel est dû et les membres à rappeler : le maître de jeu qui dirige la séance, puis les joueurs, sans
ceux qui ont dit qu'ils sont absents.

Une page contient au plus 1000 rappels : le `toRemind()` du stockage ne donne que les séances planifiées dont le rappel
est dû dans la fenêtre, par début puis par identifiant, pour que les séances d'une série sans rappel, ou pas encore dues,
n'occupent jamais une page. Quand la fenêtre en contient plus, le `next` de la page est un `ReminderCursor`, la séance
où la lecture s'est arrêtée : repassé avec la même fenêtre, il donne la page suivante ; sur la dernière page, il est
null.

Dans une page, le rappel dû le plus tôt vient d'abord. Les pages suivent le début des séances, pas le moment où leurs
rappels sont dus : quand les séries n'ont pas le même `reminder`, une page suivante peut contenir un rappel dû plus tôt.
Une tâche qui les envoie dans l'ordre lit d'abord toutes les pages.

Le planificateur ne garde rien entre les appels : la tâche planifiée de l'application lit toutes les pages de sa
fenêtre, puis passe la fin de la fenêtre comme début de la suivante, pour que chaque rappel soit dû une fois et que les
séances d'une série ne poussent jamais les rappels d'une autre hors d'une fenêtre.
