<!-- phil-dev source-sha256=97bef77d10c47fdd216e9d95df6b4e0e19e6a5866b64d493560dc0ade1e692e2 -->
# Base de données

Six tables, mappées par attributs sur les entités en lecture seule de `Tilttek\SessionSchedulerBundle\Domain\Model` :

| Table | Contient |
|---|---|
| `tilttek_session_scheduler_series` | Une série : sa campagne, son maître de jeu, sa première séance, son fuseau horaire, sa règle RFC 5545, ses réglages et sa version. |
| `tilttek_session_scheduler_player` | Les joueurs de chaque série, par position. |
| `tilttek_session_scheduler_session` | Une séance : sa série, son début, l'occurrence qu'elle représente, son statut, son remplaçant et sa version. |
| `tilttek_session_scheduler_reply` | Ce que chaque membre a répondu pour une séance. |
| `tilttek_session_scheduler_reminder` | Les rappels remis, jusqu'au début de leur séance. |
| `tilttek_session_scheduler_feed` | L'empreinte de l'adresse de calendrier de chaque membre. |

Les joueurs et les séances partent avec leur série, les réponses et les rappels avec leur séance. Une application peut
lire les entités en DQL ; elle n'écrit que par `ScheduleChanges`, puisque les stockages ne passent pas par le
gestionnaire d'entités.

Les noms des campagnes et des membres ne sont pas gardés : les tables portent leurs identifiants. Les dates sont en UTC,
à la seconde : un début qui a une fraction de seconde est refusé avec `InvalidSchedule`.

## Écritures simultanées

`DbalSessionStore` implémente `Tilttek\SessionScheduler\Contract\SessionStore`. Il compare la version dans le `UPDATE`
lui-même, et écrit les joueurs ou les réponses qui diffèrent dans la même transaction. Une écriture qui trouve une autre
version, un identifiant pris, un interblocage ou un verrou tenu trop longtemps n'écrit rien et reçoit
`ScheduleConflict`.

`ScheduleChanges` fait un changement entier dans une seule transaction, et le refait en cas de conflit, cinq fois au
plus :

```php
use Tilttek\SessionScheduler\SessionScheduler;

$moved = $changes->make(static fn (SessionScheduler $scheduler): array => $scheduler->postpone($session, 7, $gameMaster));
```

Un report appelé sur `SessionScheduler` lui-même est fait en entier ou refusé, lui aussi, dans la transaction du
stockage. Il n'est pas refait après un conflit, et ses événements partent comme la bibliothèque les envoie.

Quand l'application ouvre sa propre transaction autour d'un changement, les événements sont distribués avant qu'elle se
termine, et un interblocage la marque à annuler, puisque MySQL l'a déjà défaite. L'exception de Doctrine passe alors à
la place de `ScheduleConflict` : l'application recommence toute sa transaction.

## Les membres de plusieurs organisations

Un membre est connu par son seul identifiant dans toutes les tables. Une application de plusieurs organisations garde
les séances de chacune dans une base à elle.
