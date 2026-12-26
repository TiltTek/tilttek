<!-- phil-dev source-sha256=22b6420da2a6aaeef3ef25b676e6c9c27123db5b1cfd4bb6b386c14cc81ac8e4 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/downtime` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

`Contract\EntryStore` a une nouvelle méthode, et ses méthodes `entriesOf()` et `openOf()` lisent les projets communs
d'un personnage : un magasin de l'application doit suivre.

### Ajouté

- Projets communs : `Downtime::choose()` prend `shared`, et `join()` et `leave()` mettent d'autres personnages de la
  campagne au travail sur le projet et les en retirent. `Contribution` garde les jours que chacun a dépensés ; une
  avance dépense une seule fois les jours de chaque personnage, un jour chacun à tour de rôle, et ceux dont le projet
  n'a pas besoin vont à l'entrée suivante de chaque file. Le projet est une seule entrée à une seule version : de deux
  changements faits en même temps, le second est refusé et rien n'en est conservé.
- `Entry::$contributions`, `isShared()`, `contributors()`, `spentBy()`, `concerns()`, `joinedBy()`, `leftBy()` et
  `advancedWith()` ; `Entry::MAX_CONTRIBUTORS`, 20 personnages.
- `Event\ProjectJoined` et `Event\ProjectLeft`.
- Prérequis : `Activity::$requirements`, jusqu'à 8 `Requirement`, chacun une activité terminée, avec les issues qui
  comptent, ou une mesure du personnage à un minimum. `Downtime::choose()` refuse avec `Exception\RequirementsUnmet`,
  sauf si le maître de jeu passe `waive` ; `Downtime::unmet()` dit ce qui manque.
- `Contract\Measures` : les mesures des personnages, telles que l'application les garde.
- `SystemRules::following()` : les activités qui en exigent une, les étapes suivantes d'une chaîne. Des règles dont les
  prérequis nomment une activité ou une issue non déclarée, ou forment un cercle, sont refusées.
- `Contract\EntryStore::confirmedOutcomes()` : les issues confirmées d'une activité à laquelle un personnage a
  travaillé.

## Non publié

La prochaine version est la 0.1.1-alpha.

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Corrigé

- `Downtime::advance()` annonce à l'observateur chaque entrée qu'il a changée, même quand il échoue sur l'une, puis lève
  sa première exception : les entrées suivantes avançaient sans avis.
- La documentation dit qu'une avance est conservée quand l'observateur échoue, et ne se refait pas : elle dépenserait
  les jours deux fois.

## 0.1.0-alpha - 2026-11-27

### Ajouté

- `Activity` : une activité que les règles d'un système déclarent pour le temps entre les séances — 1 à 365 jours,
  jusqu'à 8 coûts, 1 à 16 issues et une résolution —, vérifiée comme un tout, avec `totals()` sur ses jours.
- `Cost` et `CostBasis` : ce qu'une activité coûte dans une ressource, de 1 à 1 000 000, payé une fois ou pour chaque
  jour.
- `Outcome` et `Effect` : un résultat avec son libellé, son texte et jusqu'à 8 gains ou pertes dans les ressources que
  le système nomme, chaque ressource une fois ; des textes en UTF-8 valide, sans espaces aux extrémités, sans caractères
  de contrôle dans une ligne ni forçages de direction nulle part.
- `Resolution` et `Band` : une activité se termine par une issue fixe, ou par l'issue de la tranche où tombe son total ;
  1 à 16 tranches sans chevauchement ni trou, un total au-delà tombant dans la plus proche ; l'expression de dés gardée
  telle que le système l'écrit, bornée dans sa forme, pour que le lanceur la lise.
- `SystemRules` : les 1 à 64 activités d'un système de jeu, chaque clé une fois.
- `Entry` et `Stage` : une activité dans le journal d'un personnage, gardée entière telle qu'elle a été déclarée, avec
  les jours passés, le jet et l'issue, de la file d'attente à l'attente de son jet puis à la résolution, jusqu'à la
  confirmation ou l'annulation ; des valeurs vérifiées selon l'étape, chaque changement renvoyant une nouvelle valeur.
- `Downtime` : un joueur ou le meneur de jeu choisit une activité, jusqu'à 8 ouvertes par personnage ; le meneur de jeu
  avance une campagne de 1 à 365 jours, passés sur la file de chaque personnage dans l'ordre choisi, les jours dont une
  entrée n'a pas besoin allant à la suivante, chaque changement gardé d'un coup ou aucun ; un jet noté depuis la table,
  ou lancé par un lanceur ; le meneur de jeu confirme l'issue ou en nomme une autre, et annule une entrée ouverte, un
  joueur la sienne tant qu'elle attend dans la file ; un journal lu dans l'ordre choisi, jusqu'à 1000 ; il ne garde
  aucun état entre les appels.
- `Contract\Roster`, `Contract\Roller` et `Contract\RuleBook` : qui mène une campagne et qui joue un personnage, le
  total d'une expression de dés, et les activités de chaque système ; `Rules\InMemoryRuleBook` sur les règles déclarées
  une fois.
- Les événements `ActivityChosen`, `ActivityProgressed`, `ActivityCompleted`, `ActivityResolved`, `ActivityConfirmed` et
  `ActivityCancelled`, par identifiants seulement, annoncés une fois à un `Contract\DowntimeObserver`.
- `Contract\EntryStore`, gardé à une version en entier ou pas du tout et lu dans l'ordre choisi par personnage, par
  entrées ouvertes et par entrées en file d'une campagne, et `Store\InMemoryEntryStore` pour les tests.
- Les exceptions `InvalidDowntime`, `UnknownActivity`, `DowntimeRefused`, `EntryNotFound` et `DowntimeConflict`, sous
  `DowntimeException`.
- Des bancs d'essai de la plus grande campagne avancée d'un jour, et des plus grandes règles vérifiées en entier.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
