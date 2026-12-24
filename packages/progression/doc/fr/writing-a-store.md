<!-- phil-dev source-sha256=9b9c4881017f72132e8467079ebb4984775fafd077291570e0915373e30b5e20 -->
# Écrire un magasin

La progression est gardée dans trois magasins. Une application qui n'utilise pas le bundle les implémente sur son
stockage ; chacun doit réussir le cas de test de contrat que fournissent les tests de la bibliothèque.

## `ExperienceStore`

| Méthode | Contrat |
|---|---|
| `add(Gain)` | Écrit le gain une fois par piste, par règle et par activité, son annonce due ; faux quand il existe déjà |
| `undelivered(subject)` | Les gains du sujet dont l'annonce est due, dans l'ordre où ils sont survenus |
| `markDelivered(Gain)` | Note l'annonce du gain donnée ; rien quand le gain n'existe pas |
| `remove(activity)` | Retire et retourne chaque gain de l'activité, sous forme de liste |
| `total(track, subject, season)` | La somme des gains du sujet sur la piste dans la saison, le code vide pour aucune saison |
| `lifetime(track, subject)` | La somme de toutes les saisons |
| `seasons(track, subject)` | Un `Total` par saison, ceux en dehors de toute saison omis |
| `earned(track, rule, subject, since, until)` | Ce que la règle a donné de `since`, inclus, à `until`, exclu |
| `totalsSince(since)` | Les totaux complets de chaque piste, sujet et saison ayant un gain à partir de `since` |
| `of(subject)` | Les gains du sujet, dans l'ordre où ils sont survenus |
| `ofMember(member)` | Les gains dont le sujet ou le membre est le membre, dans l'ordre où ils sont survenus, pour une exportation |
| `forget(since)` | Supprime les gains à partir de `since`, tous quand il est null |
| `eraseMember(member)` | Supprime les gains dont le sujet ou le membre est le membre |

## `MilestoneStore`

`reach()` écrit un `ReachedMilestone` une fois par piste, par jalon, par sujet et par saison, son annonce due ;
`undelivered()` énumère ceux d'un sujet dont l'annonce est due et `markDelivered()` en note un donné ; `of()` énumère
ceux d'un sujet dans l'ordre où ils ont été atteints, `ofMember()` ceux dont le sujet ou le membre est le membre, pour
une exportation ; `eraseMember()` supprime ces derniers. Dans une base de données, une colonne booléenne `delivered`
sur chacune des deux tables garde l'annonce : vraie par défaut pour les lignes écrites avant elle, fausse à
l'insertion, et passée à vraie par une mise à jour conditionnelle.

## `StreakStore`

`add()` écrit un `StreakGesture` une fois par série et par activité ; `remove()` retourne et supprime les gestes d'une
activité ; `units()` énumère les unités actives d'un membre, triées, chacune une fois ; `freeze()`, `thaw()` et
`frozen()` gardent les unités gelées, et `pause()`, `unpause()` et `paused()` celles en pause, à part ; `state()`,
`save()` et `discard()` gardent un `StreakState` par série et par membre ; `alive(streak, before)` énumère les états qui
ont une série en cours dont la dernière unité active est avant `before` ; `forget()` supprime les gestes à partir d'un
moment.

`excuse()`, `lift()` et `excuses()` gardent les `Excuse` par clé, avec les membres qu'elles nomment, triées par leur
début, puis par clé ; `share()`, `acceptShared()` (faux quand il n'y en a pas ou qu'elle a déjà été acceptée),
`unshare()`, `shared()` et `sharedWith()` gardent les `SharedStreak` par clé, avec la série où chacune a été vue la
dernière fois, `sharedWith()` triées par clé ; `seeShared()` note cette série, et `aliveShared(streak)` énumère les
séries partagées dont la série est au-dessus de 0, triées par clé ; `remind()`, `stopReminding()`, `reminder()` et
`reminders()` gardent un `Reminder` par série et par membre, `reminders()` triés par membre ; `markReminded(read, unit)`
note la dernière unité annoncée, par une seule mise à jour conditionnelle, sur le rappel encore aux minutes lues, et
n'en insère jamais : il a pu être coupé ou effacé entre-temps. `eraseMember()` supprime
tout ce qui concerne un membre, y compris les séries qu'il partage, et le retire des excuses qui le nomment, en
supprimant celle qui ne nommait que lui ; les autres excuses restent, elles sont celles du site.

Les gains et les gestes sont écrits une seule fois même quand deux processus les écrivent au même moment : une clé
unique sur la piste, la règle et l'activité (la série et l'activité), et une insertion qui n'écrit rien sur un doublon.
