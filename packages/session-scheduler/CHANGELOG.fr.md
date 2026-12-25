<!-- phil-dev source-sha256=6d3f3456495fdb3fe6a9761eb46c909d5d4e136eceae97d2d9b6793cddfb2f47 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/session-scheduler` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

### Modifié

- `Contract\SessionStore` a une nouvelle méthode, `saveAll()`, qui garde une liste de séances, toutes ou aucune, et
  `saveSeries()` reçoit en second argument les séances que son changement touche, gardées avec la série ou pas du tout.
  Un stockage à vous ajoute les deux, chacune dans une transaction.
- `SessionScheduler::postpone()` déplace toutes les séances ou aucune : un conflit sur l'une laissait déplacées celles
  qui la précédaient. Il refuse, par un `ScheduleRefused`, de mettre deux séances au même moment au changement d'heure,
  et annonce à l'observateur chaque séance déplacée avant de lever la première exception de celui-ci.
- Un membre qui quitte une série, ou ne dirige plus une séance, perd sa réponse aux séances à venir, et répond de
  nouveau s'il revient : `changeSeries()` et `substitute()` ramenaient l'ancienne réponse. `Session::withRepliesOf()`
  garde les réponses des membres nommés.

### Corrigé

- `SessionScheduler::plan()` saute une occurrence où commence une séance déplacée depuis, et `add()` et `reschedule()`
  refusent un tel début : deux séances d'une série, et leurs rappels, pouvaient tomber au même moment.
- `SessionScheduler::changeSeries()` refuse un nouveau joueur qui est le maître de jeu remplaçant d'une séance à venir ;
  un membre nommé aux deux titres est sollicité et rappelé une seule fois.
- `SessionScheduler::proposeReplacement()` ne propose plus le dernier jour quand une séance y commence plus tard, et
  garde l'heure de la série après un jour dont l'heure est sautée au changement d'heure.
- La documentation dit que les rappels sont dans l'ordre où ils sont dus dans une page seulement, et qu'un avis sur
  lequel l'observateur a échoué n'est pas annoncé de nouveau.
- La fin d'une séance, le préavis d'une absence et le moment d'un rappel comptent des heures et des minutes écoulées
  quand l'heure change : ils étaient décalés d'une heure ce jour-là.
- `SessionScheduler::postpone()` refuse, par un `ScheduleRefused`, de déplacer plus de 100 séances, avant qu'aucune ne
  bouge : il déplaçait les 100 premières et laissait les autres, si bien que deux séances et leurs rappels pouvaient
  tomber au même moment.

## 0.2.0-alpha - 2026-12-18

### Ajouté

- `ReminderPage` et `ReminderCursor` : une page des rappels dus dans une fenêtre, et la séance où la lecture s'est
  arrêtée, où commence la page suivante.
- `SessionQuery::after()`, avec `afterStart` et `afterSession` : une lecture qui reprend après une séance, par début puis
  par identifiant.
- `Contract\SessionStore::toRemind()` : les séances planifiées dont le rappel est dû dans une fenêtre, par début puis
  par identifiant, après un `ReminderCursor` ; un stockage en base de données joint chaque séance à sa série. Un
  stockage de l'application l'implémente. `Store\InMemorySessionStore` le fait.
- `Series::reminderDue()` : le moment où le rappel d'une séance commençant à un moment est dû, ou null pour une série
  sans rappel.

### Modifié

- `SessionScheduler::reminders()` prend un dernier argument, un `ReminderCursor` ou null, et retourne une
  `ReminderPage` au lieu d'une liste : la tâche planifiée lit toutes les pages de sa fenêtre, en repassant `next`
  jusqu'à ce qu'il soit null, avant de passer à la fenêtre suivante.
- `reminders()` lit les séances à rappeler par `SessionStore::toRemind()` : une page contient au plus 1000 rappels, là
  où elle était lue dans au plus 1000 séances planifiées de toutes les séries, celles sans rappel dû comprises.
- `Contract\SessionStore::sessions()` respecte `afterStart` et `afterSession`, et `countComing()` ne compte que les
  séances auxquelles le membre joue encore ou qu'il dirige : un stockage de l'application fait les deux.

### Sécurité

- Les séances d'une série ne poussent plus les rappels d'une autre hors d'une fenêtre : `reminders()` lisait au plus
  1000 séances planifiées de toutes les séries, par début, avant de garder celles dont le rappel est dû, et la fenêtre
  avançait ensuite sans elles. Un maître de jeu qui planifie beaucoup de séances dans un stockage partagé pouvait faire
  taire les rappels des autres séries. Les rappels sont maintenant lus par pages, avec un curseur que la tâche épuise
  avant d'avancer sa fenêtre (audit T-52).
- Les confirmations d'un ancien joueur n'occupent plus son plafond de séances à venir : retiré d'une série, il ne
  pouvait plus répondre à ses séances, mais elles comptaient encore contre `maxComing` dans toutes les autres séries.
  Seules les séances auxquelles le membre joue encore ou qu'il dirige comptent ; un remplaçant garde celles qu'il dirige
  (audit T-90).
- `changeSeries()` refuse, par `ScheduleConflict`, un changement dont la version n'est pas celle sur laquelle son maître
  de jeu a été vérifié : un changement qui annonçait la version laissée par un transfert concurrent pouvait l'écraser,
  rendant la série à son ancien maître de jeu.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Series` : le calendrier d'une campagne — sa première séance dans son fuseau horaire, une règle RFC 5545 lue par
  `phil/recurrence`, son meneur de jeu, jusqu'à 50 joueurs, les minutes d'une séance, le quorum, le préavis d'une
  absence (24 heures par défaut) et un rappel ou aucun — borné et vérifié.
- `Session`, `SessionStatus` et `Reply` : une séance, l'occurrence qu'elle représente, si elle est hors calendrier, son
  statut, son meneur de jeu remplaçant et les réponses des membres.
- `SessionScheduler` : créer une série, et la modifier par son meneur de jeu, qui peut la confier à un autre ; il ne
  garde aucun état entre les appels et lit l'heure dans une horloge PSR-20.
- `SessionScheduler::plan()` : les séances des occurrences de la règle planifiées par lots de jusqu'à 100, de façon
  idempotente, une occurrence déjà planifiée, déplacée ou annulée n'étant jamais planifiée de nouveau.
- `SessionScheduler::add()` : une séance à n'importe quel début après maintenant, marquée hors calendrier quand elle
  n'est pas une occurrence de la règle, jamais refusée pour cette raison.
- `SessionScheduler::reschedule()` et `postpone()` : une séance déplacée, ou une séance et chacune des suivantes
  déplacées du même nombre de jours sur leur heure locale pour que leur espacement reste, les réponses abandonnées.
- `SessionScheduler::cancel()`, `hold()` et `substitute()` : une séance annulée, tenue une fois commencée, ou menée par
  un meneur de jeu remplaçant qui n'est pas un joueur.
- `SessionScheduler::confirm()` et `absent()` : un membre qui vient ou qui est absent, une absence annoncée après le
  préavis enregistrée et marquée comme tardive, le meneur de jeu qui mène la séance absent, et un plafond facultatif de
  séances à venir par membre.
- Le quorum : le meneur de jeu averti quand des absences font passer les joueurs sous le quorum et quand il revient, la
  séance jamais annulée d'elle-même.
- `DateProposal`, `Contract\DateProposer`, `SessionScheduler::propose()` et `proposeReplacement()` : des dates pour une
  première séance, ou les jours libres à l'heure de la série pour en remplacer une, proposées aux membres.
- `Reminder` et `SessionScheduler::reminders()` : les rappels dus dans une fenêtre de jusqu'à 31 jours, aux membres qui
  ne sont pas absents.
- `SessionQuery` et `SessionScheduler::sessions()` : les séances d'une série ou de toutes les séries, dans une fenêtre
  et un statut, la plus proche en premier.
- Les événements `SeriesCreated`, `SeriesChanged`, `DatesProposed`, `SessionPlanned`, `SessionRescheduled`,
  `SessionCancelled`, `SessionHeld`, `AttendanceConfirmed`, `AbsenceAnnounced`, `GameMasterAbsent`,
  `SubstituteAssigned`, `QuorumLost` et `QuorumRestored`, par identifiants seulement, annoncés une seule fois à un
  `Contract\SessionObserver`.
- `Contract\SessionStore`, gardé à une version, lu par requête et qui compte les séances à venir d'un membre, et
  `Store\InMemorySessionStore` pour les tests.
- Les exceptions `InvalidSchedule`, `ScheduleRefused`, `ScheduleNotFound` et `ScheduleConflict`, sous
  `SchedulerException`.
- L'adaptateur d'un sondage de planification, documenté.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
