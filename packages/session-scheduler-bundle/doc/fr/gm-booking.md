<!-- phil-dev source-sha256=fdb4f718d1503ae70a985724996cc92133f10ffd78ab77e9a4fa7fc2d12a0dca -->
# Réserver un maître de jeu

Une boutique ou une convention peut laisser ses clients réserver un maître de jeu pour une séance payée. C'est un usage
de `phil/reservation-bundle` à côté de ce bundle, plutôt qu'une de ses fonctions : la réservation tient l'heure, le
paiement et les plages libres, et la séance tient la table.

## Qui fait quoi

| Question | Paquet |
|---|---|
| Quand ce maître de jeu est-il libre, et la plage l'est-elle encore ? | `phil/reservation-bundle`, où chaque maître de jeu est une ressource à réserver. |
| Qui paie, et qu'est-ce qui est remboursé ? | Le paiement de l'application. |
| Qui joue, qui est absent, qui remplace le maître de jeu ? | Ce bundle. |

## D'une réservation à une séance

Une fois la réservation confirmée, l'application crée une série d'une séance, dont la campagne est la réservation :

```php
use Phil\Recurrence\Frequency;
use Phil\Recurrence\RecurrenceRule;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;

$series = new Series(
    'booking-'.$reservationId,
    'booking-'.$reservationId,
    $gameMaster,
    $startsAt,                                             // in the time zone of the place
    RecurrenceRule::of(Frequency::Weekly, count: 1),
    $players,
    minutes: 240,
    reminder: 24,
);

$session = $changes->make(static function (SessionScheduler $scheduler) use ($series): Session {   // ScheduleChanges
    $scheduler->createSeries($series);

    return $scheduler->add($series->id, $series->start, $series->gameMaster);
});
```

`CampaignDirectory` nomme ensuite `booking-…` comme l'application le souhaite, et donne comme membres les maîtres de jeu
qui peuvent se remplacer.

## À quoi servent les événements

| Événement | Ce que fait l'application |
|---|---|
| `GameMasterAbsent` | Cherche un remplaçant parmi ceux qui sont libres à cette heure, et appelle `substitute()`. |
| `SessionCancelled` | Annule la réservation, et commence le remboursement que promettent les conditions de vente. |
| `SessionRescheduled` | Déplace la réservation, ou refuse avant que la séance bouge. |

## Une table de mineurs

Le bundle ne connaît aucun âge. Une application qui offre des séances à des mineurs fait trois choses avant de créer la
série :

- elle n'offre que les maîtres de jeu dont la vérification des antécédents est à jour, et n'en donne aucun autre par
  `CampaignDirectory::members()`, pour qu'aucun remplaçant ne soit choisi parmi les autres ;
- elle fait réserver le parent, et garde son consentement : `phil/guardian-consent` le porte ;
- elle interdit d'enregistrer la séance sans ce consentement.

La loi du lieu dit quelle vérification est demandée, et combien de temps elle vaut : demandez à un avocat.
