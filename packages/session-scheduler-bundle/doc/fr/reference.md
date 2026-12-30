<!-- phil-dev source-sha256=cf8b49fde7fc6aaa87aa4ff68840d822b6e4918cadf94542bac978236f5b8a95 -->
# Référence

Les classes, sous `Tilttek\SessionSchedulerBundle`. Ce qui est marqué `@internal` peut changer à toute version.

| Classe | À quoi elle sert |
|---|---|
| `Application\ScheduleChanges` | `make()` : un changement avec le planificateur, en entier ou pas du tout, refait en cas de conflit ; `makeOn()` : le même, seulement tant qu'une séance est à la version qu'une page montrait |
| `Application\ScheduleReader` | `series()`, `run()`, `session()`, `runSession()`, `seriesOf()`, `countSeriesOf()`, `coming()`, `countComing()`, `comingIn()`, `pastIn()`, `calendar()`, `now()` : les séances telles qu'un membre peut les lire |
| `Application\SeriesSession` | Une séance avec sa série : `gameMaster()`, `members()`, `takesPart()`, `reply()`, `present()` |
| `Application\Reminders` | `sendDue()` : remet les rappels à envoyer |
| `Application\SessionReminder` | Ce qui est rappelé à un membre |
| `Application\CalendarFeeds` | `issue()`, `revoke()`, `givenAt()`, `memberOf()` : les adresses de calendrier |
| `Application\MemberForgetter` | `forget()` : retire un membre de toutes les séries et séances |
| `Application\DispatchedEvents` | L'observateur de la bibliothèque, sur le répartiteur d'événements |
| `Application\Contract\SessionAccess` | `member()` : qui regarde |
| `Application\Contract\CampaignDirectory` | `names()`, `runBy()`, `members()` : les campagnes |
| `Application\Contract\MemberDirectory` | `names()` : les membres |
| `Application\Contract\ReminderSender` | `send()` : dit à un membre qu'une séance vient |
| `Application\Contract\ScheduleCatalog` | Les séries et les séances d'un membre, une page à la fois |
| `Application\Contract\ReminderLedger` | Les rappels remis |
| `Application\Contract\FeedStore` | Les empreintes des adresses de calendrier |
| `Application\Contract\UnitOfWork` | `run()` : un travail gardé en entier ou pas du tout |
| `Domain\Model\SeriesRecord`, `PlayerRecord`, `SessionRecord`, `ReplyRecord`, `ReminderRecord`, `FeedRecord` | Les lignes, à lire en DQL |
| `Infrastructure\Doctrine\DbalSessionStore` | Le stockage de `tilttek/session-scheduler`, et le `ScheduleCatalog` |
| `Infrastructure\Doctrine\DbalReminderLedger`, `DbalFeedStore`, `DbalUnitOfWork` | Les autres ports, sur la même connexion |
| `Infrastructure\Privacy\SessionSchedulerPrivacy` | Le module `tilttek_session_scheduler` de `phil/privacy-bundle` |

Les séries, les séances, les réponses et les propositions sont les classes de `tilttek/session-scheduler`.

## La commande

| Commande | Ce qu'elle fait |
|---|---|
| `tilttek:session-scheduler:remind` | Remet les rappels à envoyer ; elle existe quand `reminder_sender` est réglé. |

## Les routes

Leurs noms commencent par `tilttek_session_scheduler_` :

| Route | Méthodes |
|---|---|
| `index`, `session`, `series`, `series_show`, `new`, `calendar` | GET |
| `create`, `edit`, `plan`, `add`, `dates` | GET, POST |
| `move`, `postpone`, `substitute`, `propose` | GET, POST |
| `confirm`, `absent`, `hold`, `cancel`, `calendar_issue`, `calendar_revoke` | POST |
| `feed` | GET, sans session |
| `css` | GET, publique |

## Les refus

| Code dans l'adresse | Quand |
|---|---|
| `stale` | La séance a changé depuis la lecture de la page, ou pendant chacun des cinq essais. |
| `refused` | La bibliothèque ne permet pas le changement. |
| `reply` | La séance a commencé ou est annulée, ou le membre a atteint `max_coming`. |
| `held` | La séance n'a pas commencé, ou est annulée. |
| `over` | La séance ne change plus. |
| `invalid` | Une valeur est hors de ses limites. |
| `unconfirmed` | La case qui confirme le changement n'était pas cochée. |

## Twig

| Fonction | Ce qu'elle donne |
|---|---|
| `session_scheduler_kit(component)` | Le nom d'un composant du kit UX dans l'application. |
| `session_scheduler_moment(date)` | La date et son heure, dans son propre fuseau horaire et la langue de la page. |
| `session_scheduler_day(date)` | La date seule. |
| `session_scheduler_title(session)` | Quand a lieu une séance, pour son titre : le jour, avec l'heure quand sa campagne a une autre séance ce jour-là, et le décalage avec UTC quand un changement d'heure répète cette heure. |
| `session_scheduler_zone(date)` | Le nom de son fuseau horaire. |
