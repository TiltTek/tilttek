<!-- phil-dev source-sha256=089d94d45dde1019a178dc161707bfc6f9ef4570a34ae9f8cc252efef676ffda -->
# Points d'extension

| Point | Ce que donne une application | Où |
|---|---|---|
| `Store\ExperienceStore`, `Store\MilestoneStore`, `Store\StreakStore` | Le stockage de l'expérience, des jalons et des séries, à la place des magasins en mémoire | [Écrire un magasin](writing-a-store.md) |
| `Season\SeasonSchedule` | Des saisons qui lui sont propres, à côté de `CalendarSeasons` et de `NamedSeasons` | [Saisons](seasons.md) |
| `Streak\TimezoneResolver` | Le fuseau horaire dans lequel la journée d'un membre est lue | [Séries](streaks.md#la-journée-du-membre) |
| `Contract\DayStartResolver` | Quand commence la journée d'un membre | [Séries](streaks.md#quand-commence-la-journée-du-membre) |
| `Contract\SharedStreakLock` | Le verrou qui tient à part deux invitations d'un membre, entre les processus de l'application | [Séries](streaks.md#séries-partagées) |
| `ProgressionObserver` | Ce qui est fait quand un niveau change, qu'un jalon est atteint, qu'une série commence, qu'une série est en danger ou se brise, ou qu'une série partagée se brise | [La projection](projection.md), [Séries](streaks.md#le-rappel-dune-série-en-danger) |
| `Psr\Clock\ClockInterface` | L'horloge que lisent les services : celle du système en production, une horloge fixe dans les tests | [Tests](testing.md) |

Chaque point est passé au constructeur du service qui l'utilise ; les services ne gardent aucun état propre entre deux
appels.
