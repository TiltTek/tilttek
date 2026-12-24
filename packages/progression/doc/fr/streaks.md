<!-- phil-dev source-sha256=4acb380d6dea5236f36f377c2b2511eb0c4a418e88dcebeaea524f1d62f3546b -->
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

## Le geste de la veille

Un geste compte pour son propre jour, peu importe quand il arrive au journal : une partie jouée hors ligne et
synchronisée une semaine plus tard remplit encore son jour. Avec un rattrapage, écrit `HH:MM` (`'catch_up' => '06:00'`
dans `StreakRules::fromArray()`, ou `catchUp: 360` minutes), un geste enregistré dans ce délai après la fin de son jour
(ou de sa semaine) compte encore pour lui ; au-delà, il compte pour le jour où il est enregistré. Le membre qui termine
au déjeuner la séance de la veille garde sa série ; un geste antidaté de plusieurs jours, non. Le moment de
l'enregistrement est celui de l'entrée, gardé dans le journal : une reconstruction place chaque geste là où il avait été
placé.

## Une série sur calendrier

Une série quotidienne peut ne demander que certains jours de la semaine, comme le club qui se réunit le lundi, le
mercredi et le vendredi : `'schedule' => ['mon', 'wed', 'fri']`, ou `schedule: Schedule::of([...])`. Les autres jours ne
sont ni demandés ni comptés : les manquer ne brise rien, un geste ces jours-là n'ajoute rien. Une fin de semaine libre
de série est un calendrier des cinq jours de semaine. Une série hebdomadaire n'a pas de calendrier.

## Séries en cours

`StreakCalculator` parcourt les unités à partir de la première unité active du membre. Une série se poursuit à travers
chaque unité active, qui ajoute un ; à travers chaque unité gardée (gelée, en pause, excusée) et chaque unité manquée
que la grâce pardonne, qui n'ajoutent rien ; et se brise sur toute autre unité manquée. Un calendrier laisse de côté
les jours qu'il ne demande pas. L'unité en cours n'est pas terminée : la manquer ne brise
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

## Une pause

Un membre peut mettre une série en pause (des vacances, une maladie) quand la série le permet : `'pause_per_year' => 14`
lui permet de mettre en pause 14 jours par année, comptés selon l'année civile de chaque jour, l'année ISO de chaque
semaine ; 0, la valeur par défaut, n'en permet aucune. `$progression->pause($member, 'daily-play', $from, $until)` met en
pause les jours de `from` à `until`, exclu, dans la journée du membre : chacun garde la série en vie sans l'allonger,
sans coût. Une pause ne commence pas avant aujourd'hui : personne ne met en pause un jour déjà manqué. `resume()` la
lève à partir d'aujourd'hui. Une pause qui dépasse la limite, ou qui commence dans le passé, est refusée par une
`StreakRefused`.

## Jours excusés

Quand le site fait défaut (une panne, une fermeture), `$progression->excuse(new Excuse('outage-12-12', $from, $until))`
garde en vie les séries de tous les membres sur les jours qu'elle touche, dans la journée de chacun, sans les allonger,
comme le fait un jour gelé. Elle peut nommer les séries qu'elle excuse, toutes quand elle n'en nomme aucune, et couvre
au plus une année. Les excuses sont gardées à part du journal : le balayage, les lectures et une reconstruction les
voient toutes. `lift()` en retire une, donnée par erreur ; `excuses()` les énumère.

Une excuse peut aussi nommer les membres qu'elle excuse (les joueurs d'un tournoi tenu ailleurs, les bénévoles d'un
événement) : `new Excuse('tournament', $from, $until, ['daily-play'], [$alice, $bob])` garde leurs séries et celles de
personne d'autre. Elle nomme chaque membre une fois, mille au plus ; au-delà, les jours gelés des membres conviennent
mieux. `excusesOf($member)` énumère celles qui nomment le membre, pour une exportation ; l'effacer le retire de chacune,
et une excuse qui ne nommait que lui part avec lui, plutôt que de devenir celle de tous les membres.

## Séries partagées

Deux membres peuvent tenir une série ensemble : elle n'avance que les jours où les deux font le geste. L'un invite
(`$progression->invite($key, 'daily-play', $inviter, $invitee)`), l'autre accepte (`accept($key, $invitee)`), et elle
compte à partir du jour où elle a été acceptée, dans la journée de chacun ; d'ici là, elle ne compte rien. Un jour où un
membre a joué et où l'autre avait une unité gardée (gelée, en pause, excusée) garde la série ; un jour que l'un ou
l'autre a manqué est manqué, pardonné par la grâce ou brisant la série. `sharedStreak($key)` et
`sharedStreaks($member)` donnent un `SharedStreakStatus` : la série en cours des deux, jamais lequel a manqué un jour,
pour que personne ne soit blâmé de l'avoir brisée. L'un ou l'autre membre y met fin avec `leave()`, qui refuse ou
retire aussi une invitation.

Un membre fait partie d'au plus cinq séries partagées, invitations comprises (l'argument `sharedLimit` de `Progression`
change la limite), et deux membres partagent une série une seule fois. Les deux sont vérifiés, et l'invitation écrite,
sous un verrou des deux membres : deux invitations au même instant ne peuvent pas dépasser la limite ensemble. Le
dernier argument de `Progression` est ce `Contract\SharedStreakLock` : `Lock\InMemorySharedStreakLock`, par défaut,
tient dans un seul processus ; une application servie par plusieurs processus donne `Lock\SymfonySharedStreakLock` sur
une fabrique de `symfony/lock` dont tous partagent le magasin (Redis, la base de données, ou un dossier sur un seul
hôte). Les verrous sont pris dans l'ordre de leurs noms, pour que deux invitations entre les mêmes membres, faites en
sens contraires, ne s'attendent jamais l'une l'autre.

Le statut d'une série partagée est compté quand il est lu ; le magasin garde aussi la série où elle a été vue la
dernière fois, mise à jour par chaque geste de l'un ou l'autre membre et par le balayage, pour annoncer sa rupture une
seule fois : `ProgressionObserver::sharedStreakBroken()` reçoit un `SharedStreakBroken` avec la série partagée, la
série que les deux avaient atteinte et le dernier jour où les deux ont été actifs. Comme le statut, il ne dit jamais
quel membre a manqué le jour : l'application avertit les deux de la même façon.

## Le rappel d'une série en danger

Le rappel est désactivé tant que le membre ne l'active pas. Quand une de ses séries commence (sa première, ou une
nouvelle après une série brisée), `ProgressionObserver::streakStarted()` en est averti, sauf s'il a déjà un rappel : le
moment de le lui offrir. `StreakStarted::$resumed` distingue le second cas du premier, pour un message qui lui souhaite
un bon retour.
`$progression->remindAt($member, 'daily-play', '20:00')` l'active à cette heure de la journée du membre,
`stopReminding()` le désactive, `reminder()` le lit.

`$progression->remind()`, lancé une fois par heure, avertit `ProgressionObserver::streakInDanger()` pour chaque membre
dont l'heure est venue, dans sa propre journée, dont la série est en vie et dont la journée demande un geste ni fait ni
gardé : une fois par jour, ou le dernier jour de la semaine pour une série hebdomadaire. Le `StreakInDanger` porte la
série en cours, le jour encore à faire et la grâce restante ; l'application le passe à ses notifications, sur un ton
neutre. Un observateur qui échoue est averti de nouveau à la ronde suivante. Un rappel coupé, changé ou effacé pendant
la ronde le reste, et le membre n'est pas averti, sauf si l'avis était déjà parti ; une nouvelle heure est lue à la
ronde suivante.

## Une série brisée

Une série se brise une seule fois, et `ProgressionObserver::streakBroken()` en est averti. Cela se produit au prochain
geste du membre, quand il trouve terminée la série en cours, ou par `$progression->sweep()`. L'application lance ce
balayage une fois par heure, puisque les membres vivent dans des fuseaux horaires différents ; il n'examine que les
séries encore en vie dont la dernière unité active est passée, et les séries partagées encore en vie à leur dernière
lecture. Une annulation recompte une série, et les séries partagées qu'elle a fait avancer, sans annonce.
