<!-- phil-dev source-sha256=a6e3a2411c5cb076a2071aabd2137711b438e006f65bc370545369f1ac240a7f -->
# Séries

Une `StreakRule` compte les jours (ou les semaines ISO, avec `StreakUnit::Week`) consécutifs où un membre fait l'un des
gestes qu'elle lit, avec les faits que doit contenir le contexte de l'activité.

```php
new StreakRule('daily-play', ['game.played'], StreakUnit::Day, new Grace(1, 7));
```

## La journée du membre

Une journée est celle du membre, pas celle du serveur. Un `TimezoneResolver` donne le fuseau horaire de chaque
activité : `FixedTimezone` pour un site dont les membres partagent le même, `ContextTimezone('timezone', $fallback)`
pour le lire dans le contexte de l'activité, que l'application remplit quand elle enregistre le geste, à partir du
profil du membre sur le serveur, jamais d'une valeur envoyée par le client : un client qui choisit le fuseau horaire de
chaque geste peut le placer dans une plage de 26 heures et garder une série quotidienne en vie en agissant un jour sur
deux. Gardé avec
l'activité, le fuseau horaire reste le même lors d'une reconstruction, même après un déménagement du membre. L'état
d'une série retient le fuseau horaire du dernier geste du membre, qu'utilisent le balayage et les lectures.

## Quand commence la journée du membre

La journée d'un membre peut finir après minuit : avec une journée qui commence à 4 h, la partie finie à 1 h compte pour
la soirée de la veille. Un `Contract\DayStartResolver` dit quand commence la journée de chaque activité, en minutes
après minuit dans le fuseau du membre : `FixedDayStart::at('04:00')` pour tous les membres,
`ContextDayStart('day_start', $fallback)` pour lire une heure écrite `HH:MM` dans le contexte de l'activité (remplie à
partir du profil du membre sur le serveur, pour la même raison que le fuseau), celle du repli quand le contexte n'en a
pas ou en a une qui n'est pas une heure. `ProgressionProjection` le prend en dernier argument ; sans lui, les journées
commencent à minuit.

L'horloge murale décide, pas le temps écoulé depuis minuit : le jour où l'on recule l'heure, 3 h 30 est encore avant
4 h. Une semaine commence au début de son lundi. L'état d'une série retient l'heure de début du dernier geste du membre
avec son fuseau, et une reconstruction relit celle de chaque geste dans l'activité, telle qu'elle était.

## Séries en cours

`StreakCalculator` parcourt les unités à partir de la première unité active du membre. Une série se poursuit à travers
chaque unité active, qui ajoute un ; à travers chaque unité gelée et chaque unité manquée que la grâce pardonne, qui
n'ajoutent rien ; et se brise sur toute autre unité manquée. L'unité en cours n'est pas terminée : la manquer ne brise
encore rien. Les unités où rien ne peut changer — avant qu'une série reprenne, et à partir de l'unité en cours — sont
sautées : le travail croît avec les unités actives, gelées et pardonnées, pas avec l'étendue du temps qui les sépare.
`StreakStatus` donne la série en cours, `current` (0 une fois brisée), la meilleure série de tous les temps, `best`,
l'unité où la série a commencé et la dernière unité active, ainsi que `graceLeft`.

## Grâce

`new Grace(allowed, window)` pardonne `allowed` unités manquées dans toute fenêtre de `window` unités consécutives :
*un jour par semaine* s'écrit `new Grace(1, 7)`. Un jour pardonné garde la série en vie sans l'allonger.

## Jours gelés

`$progression->freeze($member, 'daily-play', $day)` gèle la journée du membre qui contient le moment, lue dans son
fuseau horaire : un jour gelé manqué garde la série en vie sans l'allonger. L'application décide qui peut geler et ce
que cela coûte (une récompense achetée avec des points, quelques-uns par mois), et `thaw()` l'annule, pour un
remboursement.

Un ami peut offrir le gel : `tilttek/exchange` réserve une récompense en cadeau, payée par celui qui l'offre et tenue
par celui qui la reçoit, et l'application gèle le jour de ce dernier avant de confirmer la réservation, ou l'annule,
les points rendus à celui qui l'offrait, quand `freeze()` retourne faux.

## Une série brisée

Une série se brise une seule fois, et `ProgressionObserver::streakBroken()` en est averti. Cela se produit au prochain
geste du membre, quand il trouve terminée la série en cours, ou par `$progression->sweep()`. L'application lance ce
balayage une fois par heure, puisque les membres vivent dans des fuseaux horaires différents ; il n'examine que les
séries encore en vie dont la dernière unité active est passée. Une annulation recompte une série sans annonce.
