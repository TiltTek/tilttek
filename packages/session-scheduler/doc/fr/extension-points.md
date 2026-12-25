<!-- phil-dev source-sha256=7e7969050526161488052766f785e2625191105920e602e2ff29de601143b0d2 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les séries et les séances | Implémentez `Contract\SessionStore`, et passez-le à `SessionScheduler`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\SessionObserver`, et passez-le à `SessionScheduler`. |
| Proposer des dates aux membres | Implémentez `Contract\DateProposer`, et passez-le à `SessionScheduler`. |
| Choisir des dates par un sondage de disponibilités | Écrivez un `DateProposer` qui ouvre le sondage, et rappelez le planificateur à sa fermeture. |
| Donner l'heure | Passez une `ClockInterface` PSR-20. |

## Le stockage

`Contract\SessionStore` garde les séries et les séances, chacune à une version :

- `series()` et `session()` en donnent une par son identifiant, ou null ;
- `saveSeries()` et `save()` en gardent une à la version suivante et la retournent. Une à la version 0 est nouvelle, et
  le stockage n'a aucune série ni séance de son identifiant ; toute autre n'est gardée que si le stockage la détient à
  cette version, et `ScheduleConflict` est levée sinon, rien n'étant gardé ;
- `saveAll()` garde une liste de séances, toutes ou aucune, et les retourne dans l'ordre donné ; `saveSeries()` reçoit,
  avec la série, les séances que son changement touche, et garde la série et ces séances, ou rien. Chacune est une
  transaction dans une base de données : un conflit sur l'une annule les autres ;
- `sessions()` donne les séances qu'une `SessionQuery` accepte, au plus la limite, les plus anciennes d'abord, puis par
  identifiant. `SessionQuery::matches()` dit ce que veut dire chaque requête ; un stockage la lit à partir de `series`,
  `from`, `through`, `status`, et `afterStart` avec `afterSession`, qui ne gardent que les séances après celle-là par
  début puis par identifiant, par un index sur la série avec le début, et un sur le début avec l'identifiant ;
- `toRemind()` donne les séances planifiées dont le rappel est dû après un moment jusqu'à un autre, comme le dit
  `Series::reminderDue()` — `reminder` heures avant le début —, dans les séries qui en fixent un, par début puis par
  identifiant, au plus la limite, et après le `ReminderCursor` donné. Un stockage en base de données joint chaque
  séance à sa série, pour que les séances sans rappel dû n'occupent jamais la limite ;
- `countComing()` compte les séances planifiées commençant après un moment auxquelles un membre a dit qu'il vient, dans
  toutes les séries, seulement celles auxquelles le membre joue encore ou qu'il dirige : dans une série dont les
  joueurs comptent le membre, ou une séance dont le maître de jeu (son remplaçant, sinon celui de la série) est le
  membre. Un stockage garde les réponses là où il peut les compter par membre, jointes à la série.

`Store\InMemorySessionStore` les garde en mémoire, tant que l'objet dure : il sert aux tests. Une application les garde
dans sa base de données. Une série contient des chaînes, des entiers, un moment avec son fuseau horaire et sa règle, que
`(string) $rule` écrit comme le fait la RFC 5545 et que `RecurrenceRule::parse()` relit ; une séance contient des
chaînes, des entiers, un booléen, deux moments, une énumération et ses réponses par membre.

Le planificateur lit si un début est libre, puis écrit : deux demandes au même moment peuvent toutes deux le trouver
libre. Un stockage qui doit l'empêcher exécute chaque appel au planificateur dans une transaction qui verrouille d'abord
la ligne de la série. Un index unique sur la série et le début ne convient pas : un report déplace des séances sur le
début les unes des autres pendant qu'il écrit.

## L'observateur et ses événements

`Contract\SessionObserver::notify()` reçoit chaque fait une fois la série ou la séance gardée, par identifiants
seulement :

| Événement | Quand | Contient |
|---|---|---|
| `Event\SeriesCreated` | Une série a été créée. | |
| `Event\SeriesChanged` | Le maître de jeu a modifié une série. | |
| `Event\SessionPlanned` | Une séance a été planifiée à partir de la règle, ou ajoutée. | si elle est hors calendrier |
| `Event\SessionRescheduled` | Une séance planifiée a bougé, seule ou par un report. | si elle est hors calendrier |
| `Event\SessionCancelled` | Une séance planifiée a été annulée. | |
| `Event\SessionHeld` | Une séance a eu lieu. | |
| `Event\AttendanceConfirmed` | Un membre a dit qu'il vient. | le membre |
| `Event\AbsenceAnnounced` | Un joueur a dit qu'il est absent. | le membre, si c'est en retard |
| `Event\GameMasterAbsent` | Le maître de jeu qui dirige la séance a dit qu'il est absent. | le maître de jeu, si c'est en retard |
| `Event\SubstituteAssigned` | Un remplaçant dirige la séance, ou le maître de jeu de la série de nouveau. | le remplaçant, ou null |
| `Event\QuorumLost` | Une absence a laissé moins de joueurs que le quorum. | |
| `Event\QuorumRestored` | Un joueur qui vient a ramené la séance au quorum. | |
| `Event\DatesProposed` | Des dates ont été proposées aux membres. | la séance remplacée, ou null |

Chaque événement implémente `Event\ScheduleEvent`, dont `series` est un identifiant ; les événements d'une séance
implémentent `Event\SessionEvent`, qui ajoute `session`. Une réponse précède le quorum qu'elle change. Une application
envoie un message à partir d'eux, par Messenger, avec les identifiants seulement, et lit le reste dans le stockage : un
avis au maître de jeu sur `QuorumLost` ou `GameMasterAbsent`, un sondage après `SessionHeld`, les statistiques de la
campagne à partir des séances tenues.

Un fait est annoncé une fois, après l'écriture, et jamais de nouveau : quand l'observateur échoue, le changement est
gardé, l'exception parvient à l'appelant, et refaire le même appel ne l'annonce pas. Un `reschedule()` vers le début
qu'a maintenant la séance ne change rien, et un second `postpone()` déplacerait encore les séances ; `plan()` s'arrête à
la séance dont l'avis a échoué, et planifier de nouveau reprend après elle. Un report annonce chaque séance déplacée
avant de lever la première exception. Pour ne perdre aucun avis, l'application entoure l'appel d'une transaction de base
de données où l'observateur ne fait qu'écrire l'événement dans une boîte d'envoi, envoyée plus tard : un échec annule
alors le changement avec son avis, et l'appel est refait. Sans elle, relisez les séances dans le stockage après un
échec, et dites aux membres ce qu'il contient.

## Le proposeur et un sondage de disponibilités

`Contract\DateProposer::propose()` reçoit un `DateProposal` : la série, la séance remplacée ou null, les débuts
candidats, les plus anciens d'abord, les membres sollicités (le maître de jeu qui dirige la séance, puis les joueurs) et
les minutes. Il les propose aux membres comme l'application le choisit : un sondage de disponibilités, une grille de
disponibilités, un message.

Un sondage de disponibilités, comme celui de `phil/scheduling-poll-bundle`, répond plus tard. L'adaptateur ouvre le
sondage avec les dates de la proposition comme options et retient à quoi il sert ; à la fermeture du sondage,
l'application appelle le planificateur avec la date choisie : `add()` pour une nouvelle séance, `reschedule()` pour un
remplacement. Avec un service de sondage propre à l'application, qui ouvre un sondage sur des options fixes et rappelle
à sa fermeture :

```php
use Override;
use Tilttek\SessionScheduler\Contract\DateProposer;
use Tilttek\SessionScheduler\DateProposal;

final readonly class PollDateProposer implements DateProposer
{
    public function __construct(private SchedulingPolls $polls)   // the application's poll service
    {
    }

    #[Override]
    public function propose(DateProposal $proposal): void
    {
        $this->polls->open(
            subject: $proposal->session ?? $proposal->series,  // what the poll decides, read back when it closes
            options: $proposal->candidates,                       // instants: each member answers in their own zone
            voters: $proposal->members,
            minutes: $proposal->minutes,
        );
    }
}

// When the poll closes, with the option most members answered yes or if need be:
$closed->subject === $series
    ? $scheduler->add($series, $chosen, $gameMaster)
    : $scheduler->reschedule($closed->subject, $chosen, $gameMaster);
```

La date choisie peut avoir été prise par une autre séance de la série pendant le sondage : `add()` et `reschedule()`
lèvent alors `ScheduleRefused`, et l'application demande un autre choix.

Le paquet ne dépend d'aucune bibliothèque de sondage : l'adaptateur appartient à l'application.

## L'horloge

`SessionScheduler` lit l'heure dans la `ClockInterface` PSR-20 qu'on lui donne, et nulle part ailleurs : ce qui est
passé, si une absence est en retard, où la planification commence. Un test lui donne une horloge qu'il règle.
