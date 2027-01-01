<!-- phil-dev source-sha256=7c90732e10b48602fd4171f23f5cf91ffeb5e38c1a7254085f9a150738f81fee -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/progression` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.6.1-alpha.

### Modifié

- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

## 0.6.0-alpha - 2026-12-26

### Corrigé

- Une tournée de rappels, `Progression::remind()`, relit le rappel de chaque membre juste avant de l'avertir, et passe
  ceux qui ont été coupés, changés ou effacés depuis le début de la tournée. Elle note ensuite l'unité annoncée sur le
  rappel encore là, et ne réécrit plus celui qu'elle a lu au départ : un rappel coupé, mis à une autre heure ou effacé
  pendant la tournée revenait, même après l'effacement du membre, et un membre qui venait de le couper recevait encore
  l'avis.

### Modifié

- **Rupture pour un magasin de l'application** : `Store\StreakStore` gagne `markReminded(Reminder $read, int $unit)`,
  qui note l'unité annoncée seulement tant que le rappel du membre est aux minutes lues, et n'en insère jamais. Voir
  [Mise à niveau](doc/fr/upgrading.md).

## 0.5.1-alpha - 2026-12-22

### Corrigé

- Les jours d'une excuse ou d'une pause et le temps de rattrapage sont justes autour d'un changement d'heure, quand
  l'horloge est dans un fuseau qui en a un : l'écart était d'une heure.

## 0.5.0-alpha - 2026-12-18

### Ajouté

- Brouillons et personnages d'essai (cat. 13, GN) : `Build\Purchase` et `Build\Catalog` disent ce que l'expérience
  d'une piste achète dans un jeu — jusqu'à 500 achats à un coût par rang, 1 à 100 rangs, n'exigeant que des achats
  déclarés avant eux, remboursés ou non — ; `Build\Build` tient les rangs d'un personnage ; `Build\Drafts` garde jusqu'à
  10 brouillons sur la même expérience, chaque enregistrement d'un nom à sa version suivante, en vérifie un par
  `problems()` (`Build\Problem`, `Build\Flaw` : inconnu, trop de rangs, exigence manquante, remboursement, budget
  dépassé) et laisse le meneur l'appliquer par `apply()`, consigné dans une `Build\Application` ; un brouillon
  enregistré avec un `trialBudget` est un personnage d'essai, à partir de rien, jamais appliqué. `Build\DraftsCodec`
  les garde dans une colonne JSON. `Exception\DraftRefused` porte les problèmes d'un brouillon refusé.
- Une `Excuse` peut nommer les membres qu'elle excuse (120-46) : son dernier argument, chaque membre une fois, mille au
  plus ; tous les membres quand elle n'en nomme aucun. `Excuse::covers()`, `names()` et `without()` ;
  `Progression::excusesOf()` énumère celles qui nomment un membre, pour une exportation, et l'effacement d'un membre le
  retire de chacune, en supprimant l'excuse qui ne nommait que lui.
- `ProgressionObserver::sharedStreakBroken()` reçoit un `Streak\SharedStreakBroken` (120-47) une fois brisée la série
  d'une série partagée, trouvée par le geste de l'un ou l'autre membre ou par le balayage, qui la compte désormais parmi
  les séries brisées ; comme le statut, il ne dit jamais quel membre a manqué le jour. `SharedStreak` garde la série où
  elle a été vue la dernière fois (`$current`, `$lastActive`, `isAlive()`, `seenAt()`).
- La limite des séries partagées tient sous un verrou (120-48, sécurité) : `Progression::invite()` vérifie les deux
  membres et écrit l'invitation sous un `Contract\SharedStreakLock` des deux, nouveau dernier argument de
  `Progression`. `Lock\InMemorySharedStreakLock`, par défaut, tient dans un seul processus ;
  `Lock\SymfonySharedStreakLock` tient entre les processus sur une fabrique de `symfony/lock`, désormais suggéré, ses
  verrous pris dans l'ordre de leurs noms.

### Modifié

- `ProgressionObserver::streakStarted()` est aussi averti quand une série commence après une série brisée (120-44), et
  `StreakStarted::$resumed` la distingue de la première ; le membre qui a un rappel n'est toujours averti de rien. La
  pause reste désactivée par défaut (`pause_per_year` 0, 120-45).
- `ProgressionObserver` gagne `sharedStreakBroken()`, et `Store\StreakStore` gagne `seeShared()` et `aliveShared()` et
  retire un membre des excuses dans `eraseMember()` : un observateur ou un magasin propre à l'application les ajoute.

## 0.4.0-alpha - 2026-12-16

### Ajouté

- Séries partagées (HD1) : `Progression::invite()`, `accept()` et `leave()` permettent à deux membres de tenir une
  série ensemble, qui n'avance que les jours où les deux font le geste, à partir du jour où elle a été acceptée ;
  `sharedStreak()` et `sharedStreaks()` donnent un `Streak\SharedStreakStatus`, la série en cours des deux, jamais
  lequel a manqué un jour. Un membre fait partie d'au plus cinq séries partagées, invitations comprises
  (`Progression::SHARED_LIMIT`, dernier argument du constructeur).
- Jours excusés (HD2) : `Progression::excuse()` garde une `Excuse` (une panne, une fermeture) pendant laquelle les
  séries qu'elle nomme ne se rompent pas, pour tous les membres, dans la journée de chacun, sans s'allonger ;
  `lift()` et `excuses()`. Une reconstruction la respecte.
- Pauses (HD3) : `Progression::pause()` met en pause la série d'un membre à partir d'un jour, sans coût, dans la limite
  annuelle de la série (`StreakRule::$pausePerYear`, `pause_per_year`, 0 par défaut : aucune pause) ; `resume()` la
  lève à partir d'aujourd'hui ; `pauses()` les liste, pour un export.
- Rattrapage (HD5) : `StreakRule::$catchUp` (`catch_up: '06:00'`) ne compte un geste pour son propre jour que s'il est
  enregistré dans ce délai après la fin de son jour, et pour le jour où il est enregistré au-delà ;
  `StreakRule::unitOf()`.
- Séries sur calendrier (HD6) : `Streak\Schedule` (`schedule: [mon, wed, fri]`) ne demande à une série quotidienne que
  certains jours de la semaine, les autres n'étant ni demandés ni comptés ; `StreakRule::asks()`.
- Le rappel d'une série en danger (HD10) : `ProgressionObserver::streakStarted()` est appelé quand la première série
  d'un membre commence et qu'il n'a pas de rappel, pour le lui offrir ; `Progression::remindAt()`, `stopReminding()`
  et `reminder()` gardent un `Streak\Reminder` à une heure de la journée du membre ; `Progression::remind()`, une fois
  l'heure, appelle `ProgressionObserver::streakInDanger()` pour chaque série en vie dont la journée attend encore son
  geste, une fois par jour (le dernier jour de la semaine pour une série hebdomadaire).
- `Exception\StreakRefused`, pour une pause, une invitation ou une réponse que la librairie refuse.

### Modifié

- `ProgressionObserver` a deux méthodes de plus, `streakStarted()` et `streakInDanger()` ; un observateur de
  l'application les implémente.
- `StreakStore` garde les unités en pause, les excuses, les séries partagées et les rappels : `pause()`, `unpause()`,
  `paused()`, `excuse()`, `lift()`, `excuses()`, `share()`, `acceptShared()`, `unshare()`, `shared()`, `sharedWith()`,
  `remind()`, `stopReminding()`, `reminder()` et `reminders()` ; `eraseMember()` efface aussi les pauses, les rappels et
  les séries partagées du membre. Un magasin de l'application les implémente et passe le cas de test de contrat.
- `StreakCalculator::status()` prend le calendrier de la série en dernier argument ; ses unités gardées sont les
  unités gelées, en pause et excusées.
- `StreakRule` prend un calendrier, un rattrapage et une limite annuelle de pause en derniers arguments.

### Sécurité

- Une règle d'expérience plafonnée ne donne rien pour une activité que le journal a écrite plus de cinq minutes après
  la fin de la période où elle est datée : un client qui a reculé son geste à un jour dont il n'avait pas usé le
  plafond ne récolte plus ce plafond. La période reste celle du moment déclaré ; la marge est le nouveau dernier
  argument de `ProgressionProjection`, `$lateness` (audit T-60).

## 0.3.0-alpha - 2026-12-15

### Ajouté

- Remises à zéro (GP22) : `Progression::reset()` ramène un sujet à zéro sur une piste, l'historique et les jalons
  gardés, par des gains de la règle `#reset` (`Gain::RESET_RULE`, `Gain::isReset()`) qui reprennent l'expérience de
  chaque saison ; une clé remet à zéro une fois.

### Modifié

- `ExperienceStore::forget()` garde les gains d'une remise à zéro, qu'aucune activité ne rapporte : un magasin de
  l'application fait de même.

## 0.2.1-alpha - 2026-12-11

### Ajouté

- `Contract\DayStartResolver`, `Streak\FixedDayStart` et `Streak\ContextDayStart` : l'heure où commence la journée
  d'un membre, pour tous ou lue dans le contexte de l'activité, pour qu'avec une journée qui commence à 4 h la partie
  finie à 1 h compte pour la soirée de la veille. `ProgressionProjection` la prend en dernier argument, minuit par
  défaut ; `StreakUnit::index()` lit la journée à partir d'elle selon l'horloge murale ; `StreakState::$dayStart` garde
  celle du dernier geste, que lisent le statut, les jours gelés et le balayage. `StreakUnit::minutes()` lit une heure
  écrite `HH:MM`.

### Modifié

- `StreakKeeper::record()` prend l'heure de début de la journée du geste en dernier argument, et `StreakState` en
  dernière propriété ; un magasin écrit pour la 0.2 la garde avec le fuseau.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `ExperienceStore` et `MilestoneStore` gardent l'avis de chaque gain et de chaque jalon tant qu'il est dû : `add()` et
  `reach()` le gardent dû, `undelivered($subject)` les énumère et `markDelivered()` en note un comme donné. Les deux
  donnent aussi `ofMember($member)`, les lignes dont le sujet ou le membre est le membre. Un stockage écrit pour 0.1
  implémente les trois méthodes de chacun.
- `ProgressionProjection` avertit l'observateur au moins une fois : le gain et les jalons qu'il franchit sont écrits
  avec leurs avis dus avant que l'observateur soit averti, et notés comme remis après. Un observateur qui échoue les
  laisse dus ; l'entrée remise de nouveau, la prochaine activité du sujet sur la piste, ou `deliver()` les annonce, les
  niveaux de plusieurs gains dus à la fois. `StreakKeeper` annonce une série brisée avant d'enregistrer l'état, pour
  qu'un observateur qui a échoué soit averti de nouveau. Les observateurs doivent être idempotents.

### Ajouté

- `ProgressionProjection::deliver()` : les avis dus à un sujet donnés à l'observateur, pour reprendre après un échec.
- `Progression::gainsOfMember()` et `milestonesOfMember()` : ce que le membre et ses gestes ont gagné, ceux d'un
  personnage compris, pour une exportation.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `Curve` et `Level` : l'expérience à laquelle commence chaque niveau, linéaire, quadratique, exponentielle ou une table
  que l'application écrit, de 2 à 1000 niveaux et au plus 10^15 d'expérience ; où se situe une quantité d'expérience —
  le niveau, l'expérience à laquelle il a commencé, le suivant, ce qui est gagné et ce qui manque, le pourcentage
  parcouru.
- `Period`, `Cap`, `ExperienceRule` et `Gain` : de l'expérience par unité de la quantité d'une activité ou par activité,
  pour des verbes par motif et des conditions de contexte, plafonnée par sujet sur un jour, une semaine ISO, un mois,
  une année ou depuis toujours ; l'expérience qu'une activité a apportée à un sujet sur une piste, par une règle, dans
  une saison.
- `Season`, `SeasonSchedule`, `SeasonLength`, `CalendarSeasons` et `NamedSeasons` : des saisons qui suivent le
  calendrier par mois (`2026-11`), trimestre (`2026-q4`) ou année (`2026`) dans un fuseau horaire, ou des saisons
  nommées et datées qui ne se chevauchent jamais et peuvent laisser du temps entre elles.
- `Subject`, `Milestone`, `Track` et `Tracks` : des pistes dont l'expérience va au membre ou à l'objet du geste, avec
  leurs règles, leur courbe, leurs saisons et leurs jalons d'expérience ou de niveau ; `Tracks::fromArray()` à partir
  d'une configuration, avec le fuseau horaire des plafonds et des saisons civiles ; `Names`, la vérification des noms
  des pistes, des règles, des jalons, des saisons et des séries — de 1 à 64 lettres minuscules, chiffres, `_`, `.` ou
  `-`, commençant par une lettre.
- `StreakUnit`, `Grace`, `StreakRule`, `StreakRules`, `StreakStatus` et `StreakCalculator` : des jours ou des semaines
  ISO d'affilée, une grâce d'un certain nombre d'unités manquées dans une fenêtre, des unités gelées, l'unité en cours
  pas encore finie, la série en cours et la meilleure, comptées sans visiter les unités où rien ne peut changer ;
  `StreakRules::fromArray()` à partir d'une configuration.
- `TimezoneResolver`, `FixedTimezone` et `ContextTimezone` : le fuseau horaire dans lequel se lit la journée d'un
  membre, un pour tous ou celui que porte le contexte de l'activité, écrit par l'application à partir du profil du
  membre.
- `LevelChange`, `ReachedMilestone` et `ProgressionObserver` : ce qu'annoncent la projection et le balayage — un niveau
  gagné ou perdu, un jalon atteint, une série brisée.
- `ExperienceStore`, `MilestoneStore` et `StreakStore`, avec `InMemoryExperienceStore`, `InMemoryMilestoneStore` et
  `InMemoryStreakStore` : des gains écrits une seule fois par piste, règle et activité, des totaux par saison sous forme
  de `Total`, l'expérience qu'une règle a donnée dans une période, les totaux avant une reconstruction ; des jalons
  atteints une seule fois par sujet et par saison ; des gestes de série une seule fois par série et par activité, des
  unités gelées, et l'état qui dit quand une série se brise ; chacun avec son effacement d'un membre. Les
  implémentations en mémoire se vident avec `reset()`, pour un processus de longue durée.
- `StreakState`, `StreakGesture`, `StreakBroken` et `StreakKeeper` : les gestes enregistrés et l'état mis à jour, une
  série brisée annoncée une seule fois — par un geste ultérieur ou par le balayage, dans le fuseau horaire du membre —,
  les annulations recomptées en silence, les unités gelées et dégelées.
- `ProgressionProjection` : une projection de `tilttek/activity` qui apporte l'expérience de chaque activité à ses
  pistes dans leurs saisons jusqu'aux plafonds, annonce les niveaux franchis et les jalons atteints, rend actives les
  unités de série des membres, reprend ce qu'une activité annulée a apporté, et oublie l'expérience et les gestes de
  série d'une période avant une reconstruction, en n'annonçant alors que les niveaux au-dessus de ceux détenus avant.
  `ProgressionProjection::clearReplay()` oublie ce que la dernière réinitialisation a gardé pour la rejouer.
- `Progression`, `Standing`, `SeasonResult` et `Erasure` : la situation sur une piste ou sur toutes, les saisons
  passées, les jalons atteints, les gains pour une exportation, les séries, les jours gelés et dégelés, le balayage des
  séries brisées, et l'effacement d'un membre avec les gains, les jalons et les séries qu'il a retirés.
- `ProgressionException`, implémentée par `InvalidProgression`, `UnknownTrack` et `UnknownStreak`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
