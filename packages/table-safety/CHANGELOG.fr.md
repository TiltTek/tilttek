<!-- phil-dev source-sha256=3a4b60c9a2e58c31af4ab792106ce04a21539b4b2810529e7f32178dbd2a4221 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/table-safety` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.6.0-alpha.

Un stockage de l'application suit de nouveau son contrat (`doc/fr/writing-a-store.md`) :
`FeedbackStore::eraseParticipant()` et `purge()` laissent une place vide, `FeedbackStore::save()` et
`ParticipationStore::save()` donnent sa place à chaque réponse, et `SignalStore::unacknowledged()` prend le signal après
lequel commencer plutôt qu'un décalage.

### Sécurité

- Effacer un participant, ou purger les plus anciens étoiles et souhaits d'une séance, resserrait les groupes du
  sommaire : ceux du participant qui attendait un groupe prenaient la place laissée, et la différence entre les deux
  sommaires disait de qui ils venaient. `Feedback::vacated()` garde maintenant la place, sans la référence ni le texte,
  tant que la séance en contient d'un autre participant.
- Les sommaires prennent les participants selon une place que le stockage leur donne, `Feedback::$place`,
  `Participation::$agreementPlace` et `$pactPlace`, plutôt que selon le moment de leur première réponse. Deux réponses
  de la même seconde, ou un participant qui avait répondu à la séance zéro bien avant ses lignes et voiles, pouvaient
  échanger les réponses d'un participant contre celles d'un autre dans un sommaire déjà montré, et dire de qui elles
  venaient.
- Le pacte comptait comme répondants les participants dont les questions ne prenaient plus aucune réponse, et pouvait
  montrer celles de moins de personnes que le seuil.
- `TableSafety::raise()` prend à qui on a dit au participant que son nom serait montré, `$namedTo` : un signal levé
  depuis une page qui le disait anonyme le reste quand la table a depuis choisi des signaux nominatifs.

### Ajouté

- `Feedback::vacated()` et `isVacated()` ; `SessionZero\Template::keep()` et `Question::keep()`, ce qu'une séance zéro
  prend encore des réponses données avant qu'elle change.
- `SessionZero\Template::fingerprint()`, qui distingue un questionnaire d'un autre.
- `SessionZero\Answers::asked()` et `toStored()` : une réponse à une question écrite par le meneur est gardée avec son
  texte, et `TableSafety::export()` le donne, dans `session_zero_questions`.

### Modifié

- `TableSafety::unacknowledged()` prend la dernière alerte de la page précédente et retourne une `Signal\AlertPage`, ses
  alertes et ce après quoi demander la page suivante.
- `Participation::inOrderOfFirstAnswer()` cède la place à `inOrderOfAgreement()` et `inOrderOfPact()`.
- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Corrigé

- Une ligne, un voile ou un niveau donné à un thème que la table n'a plus était refusé, de sorte qu'enregistrer une
  autre réponse le perdait : `answerLinesAndVeils()` et `answerConsent()` prennent une réponse que le participant avait
  déjà.
- Une page des alertes en sautait quand d'autres étaient vues entre-temps dans une autre fenêtre.

## 0.5.0-alpha - 2026-12-18

Une réponse nomme son point d'étape, `SignalStore::lastCheckIn()` donne le
point d'étape seul, et `SignalStore` et `FeedbackStore` gagnent chacun une méthode.

### Sécurité

- Une réponse à un point d'étape nomme le point d'étape que montrait son formulaire, `Signal::$checkIn` :
  `TableSafety::raise()` prend son identifiant en dernier et refuse la réponse par `StaleCheckIn` si ce point d'étape
  n'est plus le dernier de la table, et le décompte ne compte que les réponses qui nomment le dernier point d'étape. La
  réponse d'un écran resté ouvert pendant que le meneur redemandait, ou gardée dans la même seconde que le nouveau
  point d'étape, ne compte plus pour le nouveau (audit T-57, T-87).
- `TableSafety::checkIn()` compte les réponses là où elles sont gardées, par `SignalStore::countAnswers()`, et
  `TableSafety::lastCheckIn()` dit si un point d'étape est ouvert sans lire ses réponses : afficher un écran ne lit plus
  chaque réponse au dernier point d'étape (audit T-15, T-20).
- `FeedbackStore::purge()` supprime les étoiles et les souhaits donnés pour la dernière fois avant un moment, pour
  qu'une application borne le temps où elle les garde (audit T-26).

### Ajouté

- `TableSafety::lastCheckIn()`, `SignalStore::countAnswers()` et `FeedbackStore::purge()`, dans les stockages en
  mémoire aussi ; `Signal::$checkIn`, donné comme `check_in` par `Signal::toArray()` ; `CheckInTally::counted()` ;
  `Exception\StaleCheckIn`.

### Modifié

- `SignalStore::lastCheckIn()` retourne le dernier point d'étape seul, ou null, plutôt que le point d'étape suivi de
  chaque réponse qui le suit.
- `TableSafety::raise()` refuse une réponse qui ne nomme pas le dernier point d'étape de la table.

### Retiré

- `CheckInTally::of()` : `CheckInTally::counted()` prend le point d'étape et les comptes du stockage.

## 0.4.0-alpha - 2026-12-16

`SignalStore` gagne des méthodes et un argument, `Feedback` un moment, et le
sommaire des étoiles et des souhaits change.

### Sécurité

- `TableSafety::signals()` lit pour un participant les derniers signaux que voit toute la table, filtrés par
  `SignalStore::recent()` avant sa limite : les signaux discrets ne chassent plus ceux de la table de l'écran d'un
  participant, ni ne lui apprennent par leur absence qu'un signal a été levé (audit T-70, T-71).
- Une alerte que le meneur de jeu n'a pas encore vue ne se perd plus derrière cent signaux plus récents :
  `TableSafety::unacknowledged()` les liste, la plus ancienne d'abord, par pages de `TableSafety::UNACKNOWLEDGED_PAGE`,
  et `TableSafety::countUnacknowledged()` les compte (audit T-38).
- Le sommaire des étoiles et des souhaits d'une séance prend les participants dans l'ordre de leurs premiers, gardé
  quand ils les changent : une modification ne fait plus entrer dans le sommaire les étoiles et les souhaits d'un
  participant qui attend encore son groupe. Un participant qui retire les siens garde sa place vide et cache son groupe
  jusqu'à ce qu'il réponde de nouveau, au lieu de laisser les réponses du participant suivant la prendre (audit T-40).

### Ajouté

- `SignalKind::isAlert()` et `SignalKind::alerts()` : chaque signal sauf le point d'étape et la réponse que tout va
  bien.
- `SignalStore::unacknowledged()` et `SignalStore::countUnacknowledged()`, dans `InMemorySignalStore` aussi.
- `Feedback::$firstGivenAt`, un argument facultatif de son constructeur, et `Feedback::inOrderOfFirstAnswer()`.
- `FeedbackSummary::inPlaces()` : le sommaire des places des participants, un groupe complet n'étant retenu que tant
  qu'aucun de ses participants n'a retiré ses réponses.

### Modifié

- `SignalStore::recent()` prend un auditoire, dont il lit seulement les signaux ; un stockage écrit pour la 0.3 ajoute
  l'argument.
- `TableSafety::giveFeedback()` garde le moment des premières étoiles et des premiers souhaits du participant, et ne
  garde rien pour des réponses vides d'un participant qui n'en avait donné aucune.
- `TableSafety::feedback()` construit son sommaire avec `FeedbackSummary::inPlaces()`.
- `TableSafety::export()` donne le `first_given_at` de chaque retour.

## 0.3.0-alpha - 2026-11-15

Ce que le pacte et l'entente montrent aux personnes change.

### Modifié

- `SessionZero\Pact` ne retient les réponses que par groupes entiers d'un seuil de participants, 3 par défaut, pris dans
  l'ordre où elles ont été données : sous le seuil, chaque décompte est à 0, chaque liste de textes est vide,
  `respondents` vaut 0 et `hasEnoughAnswers()` est faux ; au-delà, les réponses d'un groupe qui n'est pas plein
  attendent que le groupe se remplisse. `Pact::of()` prend le seuil ; un seuil sous 1 est une `InvalidAnswer`.
- `TableAgreement::$respondents` compte les réponses du résumé montré aux personnes, par groupes entiers du même seuil,
  plutôt que chaque participant qui a répondu. `lines()`, `veils()`, `boundary()`, `consent()`, `checklist()`,
  `themesAt()` et `preferences()` appliquent encore chaque réponse, sous le seuil aussi, pour qu'une limite ou un voile
  protège la table dès la première réponse. `TableAgreement::of()` prend le seuil.
- `TableSafety` prend le seuil de l'entente et du pacte comme `answersThreshold`, et leur donne les participations de la
  table dans l'ordre de leur première réponse, pour qu'un nouveau participant attende son groupe et qu'un participant
  qui change ses réponses garde sa place.
- `TableSafety::export()` donne le `first_answered_at` de chaque participation.
- `FeedbackSummary::DEFAULT_THRESHOLD` et `FeedbackSummary::assertThreshold()` sont ceux de `RespondentThreshold`.

### Ajouté

- `AgreementSummary` : l'entente montrée aux personnes, à partir de `TableAgreement::shown()`.
- `TableAgreement::$threshold`, `TableAgreement::shown()` et `TableAgreement::hasEnoughAnswers()`.
- `Pact::$threshold` et `Pact::hasEnoughAnswers()`.
- `RespondentThreshold` : le seuil par défaut de 3, sa vérification et le compte des groupes entiers.
- `Participation::$firstAnsweredAt` : le moment de la première réponse du participant à la table, gardé quand il change
  ses réponses, et `Participation::inOrderOfFirstAnswer()`. Le constructeur le prend en dernier ; quand il n'est pas
  donné, c'est celui de `$updatedAt`. Un `ParticipationStore` le garde et le rend.
- La documentation du seuil de l'entente et du pacte, avec ce qui protège la table dès chaque réponse et ce que le seuil
  ne cache pas.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `SignalStore` reçoit `lastCheckIn()` : le dernier point de contrôle de la table suivi de chaque réponse levée après
  lui, sans limite. `TableSafety::checkIn()` compte par lui, pour qu'un point de contrôle suivi de plus de 100 signaux
  soit encore compté ; un stockage écrit pour 0.1 l'implémente. `recent()` et sa limite de 100 restent pour les écrans.
- `FeedbackSummary` ne retient les réponses que par groupes entiers d'un seuil de participants, 3 par défaut, pris dans
  l'ordre où elles ont été données : sous le seuil, il ne retient rien, `respondents` vaut 0 et `hasEnoughAnswers()` est
  faux ; au-delà, les réponses d'un groupe qui n'est pas plein attendent que le groupe se remplisse.
  `FeedbackSummary::of()` prend le seuil, et `TableSafety` le prend comme `feedbackThreshold` ; un seuil sous 1 est une
  `InvalidAnswer`.

### Ajouté

- `FeedbackSummary::$threshold`, `FeedbackSummary::hasEnoughAnswers()`, `FeedbackSummary::assertThreshold()` et
  `FeedbackSummary::DEFAULT_THRESHOLD`.
- La documentation sur la vie privée du résumé des étoiles et des souhaits : le seuil et ce qu'il ne cache pas.

## 0.1.0-alpha - 2026-11-13

### Ajouté

- `LinesAndVeils` et `ConsentChecklist` : les limites et les voiles d'un participant et les niveaux vert, jaune et rouge
  par thème, sur les thèmes de `phil/content-warnings`, immuables et bornés, enregistrés comme tableaux, et les
  préférences d'avertissement qu'ils représentent.
- `TableThemes` : les thèmes d'un catalogue et ceux qu'une table ajoute, avec leurs libellés.
- `TableAgreement` : la limite et le niveau les plus stricts de chaque thème d'une table, sans dire qui les a donnés, et
  les préférences d'avertissement de la table.
- La séance zéro : `Question` de trois types, `Template` avec les propres questions d'un meneur de jeu, les quatre
  `Templates` intégrés — partie unique, campagne, convention, en ligne —, `Answers` et le `Pact` anonyme.
- Les signaux : `SignalKind` pour la carte X, le Script Change, la porte ouverte et les points de contrôle, `Audience`,
  `Signal`, anonyme par défaut et vu par la table ou par le meneur de jeu seul, et `CheckInTally`.
- `StarsAndWishes`, `Feedback` et le `FeedbackSummary` anonyme d'une séance.
- `TableSettings` et `SafetyTool`, avec les personnes à qui chaque outil est attribué.
- Les contrats `TableStore`, `ParticipationStore`, `SignalStore`, `FeedbackStore` et `SignalObserver`, et les stockages
  en mémoire.
- `TableSafety` : le service des outils, avec l'exportation et l'effacement d'un participant.
- Les exceptions `TableSafetyException`, `InvalidAnswer`, `ToolNotEnabled` et `NotGameMaster`.
- La documentation dans `doc/`, un fichier par sujet, avec les crédits des outils, leurs sources et les licences de
  leurs textes, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
