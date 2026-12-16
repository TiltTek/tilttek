<!-- phil-dev source-sha256=3d7de8be54fa656876c8f52aa59b63f9596d07457877142469a8155c3b9e7635 -->
# Points d'extension

| Point | Ce que donne une application | Où |
|---|---|---|
| `Store\ExperienceStore`, `Store\MilestoneStore`, `Store\StreakStore` | Le stockage de l'expérience, des jalons et des séries, à la place des magasins en mémoire | [Écrire un magasin](writing-a-store.md) |
| `Season\SeasonSchedule` | Des saisons qui lui sont propres, à côté de `CalendarSeasons` et de `NamedSeasons` | [Saisons](seasons.md) |
| `Streak\TimezoneResolver` | Le fuseau horaire dans lequel la journée d'un membre est lue | [Séries](streaks.md#la-journée-du-membre) |
| `Contract\DayStartResolver` | Quand commence la journée d'un membre | [Séries](streaks.md#quand-commence-la-journée-du-membre) |
| `ProgressionObserver` | Ce qui est fait quand un niveau change, qu'un jalon est atteint, qu'une première série commence, qu'une série est en danger ou se brise | [La projection](projection.md), [Séries](streaks.md#le-rappel-dune-série-en-danger) |
| `Psr\Clock\ClockInterface` | L'horloge que lisent les services : celle du système en production, une horloge fixe dans les tests | [Tests](testing.md) |

Chaque point est passé au constructeur du service qui l'utilise ; les services ne gardent aucun état propre entre deux
appels.
