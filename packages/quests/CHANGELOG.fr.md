<!-- phil-dev source-sha256=e013a75ced0b0242d35f3da240c90fc2e8861c8a1bfc8db2b9cf7d46aa507026 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/quests` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.6.0-alpha.

### Ajouté

- Une étape `distinct` compte les valeurs différentes d'une entrée de contexte parmi les activités qu'elle accepte :
  lieux, jours, semaines. `StepMeasure::Distinct` et `Marker`.

### Modifié

- **Rupture :** `Contribution` porte une `mark`, et le magasin la garde.
- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

## 0.5.1-alpha - 2026-12-18

### Sécurité

- `DailyDraw` classe les quêtes du jour sous une clé que HKDF-SHA256 dérive du sel avec l'étiquette
  `DailyDraw::KEY_USAGE`, et non plus sous le sel lui-même, qui est le secret du site (`%kernel.secret%` par défaut) et
  sert à d'autres usages. Les tirages restent stables d'un jour à l'autre, mais le changement de clé les change tous :
  les quêtes du jour de la mise à jour, et les tirages passés qu'une reconstruction rejoue, diffèrent de ceux tirés
  avant.

## 0.5.0-alpha - 2026-12-16

### Ajouté

- La conduite d'un rassemblement se transmet (Q117 de la ronde 118) : `Quests::handOver()` la donne, avant le
  démarrage, à un invité de l'équipe qui a accepté, l'ancien meneur restant de la partie ; `Invitation::withLead()`.

### Modifié

- Effacer le meneur d'un rassemblement ne le laisse plus sans personne pour le démarrer plus tôt : la conduite passe à
  l'invité qui a accepté le premier, à égalité par référence, ou, si aucun n'a accepté, au prochain invité qui accepte
  (`Quests::respond()`).

### Sécurité

- Une quête d'équipe qui démarre ensemble vérifie de nouveau l'appartenance à l'équipe là où une invitation sert (audit
  T-3) : un invité qui a quitté l'équipe est refusé quand il accepte (`QuestRefused`) et peut toujours refuser, un
  meneur qui l'a quittée ne démarre plus la quête ni n'en passe la conduite (`Quests::handOver()`), et le démarrage
  n'inscrit que les membres qui ont accepté et font toujours partie de l'équipe. Les invitations restent telles quelles,
  et les inscriptions déjà faites demeurent.

## 0.4.0-alpha - 2026-12-15

### Ajouté

- Délai depuis l'acceptation (GP10) : `time_limit`, une durée ISO 8601, donne à chaque membre d'une quête acceptée un
  délai depuis son acceptation (*trois parties en sept jours*) ; son activité après le délai ne compte plus.
  `Enrolment::deadline()` et `Enrolment::hasExpired()` le lisent, l'état `QuestState::Expired` le montre, et accepter
  la quête de nouveau recommence à partir de ce moment. Une quête suivie d'office et un duel n'en prennent pas.
- Quêtes d'équipe qui démarrent ensemble (HD14) : `together: true` sur une quête d'équipe. `Quests::invite()` (le
  meneur accepte en invitant des membres de l'équipe), `Quests::respond()` (chaque invité répond une fois),
  `Quests::start()` (le meneur la démarre sans attendre) et `Quests::gathering()` ; la quête démarre pour l'équipe quand
  chaque invité a répondu, ceux qui ont accepté la suivant à partir du même moment, et un invité voit
  `QuestState::Gathering` d'ici là. `Gathering\Gathering`, `Gathering\Invitation`, `Gathering\Answer`,
  `Store\InvitationStore` et `Store\InMemoryInvitationStore`, donné à `Evaluator` en septième argument ; les
  invitations sont exportées et effacées avec le membre (`Erasure::$invitations`).
- Récompenses partagées (VB22) : un `Reward` avec un `Reward\Split`, `split: earliest` ou `split: reference`, forme un
  lot d'unités entières réparti entre les membres à qui il va au prorata de ce que leur activité a apporté, par les plus
  forts restes (`Reward\LargestRemainder`), les égalités départagées comme le club l'a annoncé.
  `QuestCompleted::shares()` donne à chaque membre sa `Reward\Share` (les unités, la part exacte et si une unité vient
  d'un reste), pour une récompense partagée ou non ; `QuestProgress::$contributors` et `QuestCompleted::$contributors`
  gardent ce que l'activité de chaque membre a apporté et le moment où elle a compté pour la première fois.

### Modifié

- `QuestState` a deux cas de plus, `Gathering` et `Expired` : un `match` exhaustif sur lui les traite.
- `Quests::export()` contient les `invitations` du membre.

## 0.3.1-alpha - 2026-12-11

### Ajouté

- `Schedule\Rollover` et `Schedule\Daily` : une quête de retour chaque jour du club, à son heure de bascule (`04:00`)
  dans le fuseau du club, pour qu'une partie finie à 0 h 10 compte pour la soirée de la veille ; chaque occurrence
  porte le nom de son jour et se ferme quand la quête revient. `QuestReader` lit `daily: { at, timezone }`, ou
  `daily: true` pour minuit dans son fuseau, bornée par `opens` et `closes`.
- `Draw\DailyDraw` et `Draw\DrawnQuests` : les quêtes du jour tirées d'un groupe pour chaque membre (`pool` d'une
  quête personnelle, lu par `QuestReader`), selon le groupe, le jour, le membre et le sel du site ; `Evaluator` prend
  le tirage en sixième argument, une quête d'un groupe ne comptant pour un membre que les jours où elle est tirée pour
  lui, et `Quests::drawnToday()` lit le tirage d'un membre. Un tirage vide distingue un groupe sans quête d'un jour où
  aucune n'est ouverte.

### Modifié

- `Quest` et `Duels` vérifient qu'une durée dure à partir d'un instant fixe plutôt que de l'horloge du système, que
  phil/dev-tools 0.5 interdit hors d'une horloge PSR-20.

## 0.3.0-alpha - 2026-11-17

### Modifié

- `Contract\TeamMembership`, et `NoTeamMembership`, sous lequel aucun membre n'appartient à aucune équipe : `Quests` en
  prend un comme troisième argument et lui demande, avant qu'un membre rejoigne une quête d'équipe sous une équipe — ou
  l'accepte de nouveau —, si le membre appartient à cette équipe ; un membre qui n'y appartient pas est refusé avec
  `QuestRefused`, et aucune inscription n'est écrite. Sans lui, `Quests` utilise `NoTeamMembership`, si bien qu'une
  quête d'équipe est refusée plutôt qu'acceptée par défaut. Pour migrer une application : implémentez `TeamMembership`
  sur ses dossiers des équipes, en répondant côté serveur, et passez-le à `Quests` ; les quêtes personnelles,
  communautaires et en duel ne changent pas.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `Store\DuelStore::transition()` : un stockage ne garde un duel que si celui qui est sous sa clé a encore le statut
  dans lequel il a été lu, en une seule étape atomique ; un stockage écrit pour 0.1 l'implémente.
- `Duels` accepte, refuse, retire et fait expirer un duel seulement s'il attend encore une réponse — ou, pour une
  expiration, s'il est encore accepté — : de deux réponses données au même moment, l'une est gardée, l'autre est refusée
  avec `QuestRefused`, ou renvoie le duel quand elle a donné la même réponse. Le balayage laisse, sans le signaler, un
  duel qui a reçu une réponse depuis qu'il l'a lu.
- `QuestProjection` ne fait gagner un duel que s'il est encore accepté : un duel qui a expiré depuis sa lecture n'est
  pas gagné, et aucun accomplissement n'est écrit pour lui.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `Names`, `Scope`, `StepMeasure` et `Step` : des étapes qui lisent des verbes par motif et des conditions de contexte,
  en comptant les activités ou en additionnant leurs quantités jusqu'à une cible de 1 à 10^12, une étape qui demande une
  seule activité étant une première fois.
- `Reward`, `QuestKind`, `Admission` et `Quest` : des quêtes de 1 à 50 étapes, ordonnées ou libres, de quatre genres —
  personnelle, communautaire, d'équipe, duel —, suivies automatiquement ou sur acceptation, à la suite d'une autre
  quête, qui déclarent jusqu'à 20 récompenses, et pour un duel la durée qu'il dure une fois accepté.
- `Window`, `Schedule`, `Occurrence`, `Permanent`, `Dated` et `ScheduleReader` : des quêtes ouvertes toujours, entre
  deux dates ou à partir d'une date ou jusqu'à elle, ou aux dates que calcule un calendrier propre à l'application,
  chaque occurrence nommée par un code.
- `QuestReader` : des quêtes à partir de valeurs simples — étapes, genre, ordonnée, admission, ouverture et fermeture, à
  la suite, récompenses, durée du duel — lues dans un fuseau horaire, les clés inconnues refusées, des lecteurs de
  calendrier qui ajoutent leurs propres clés.
- `Catalog`, `WritableCatalog`, `InMemoryCatalog` et `Chains` : les quêtes d'une application par code, depuis le code ou
  une configuration, chaque chaîne vérifiée — la quête suivie existe, est du même genre, et aucune chaîne ne boucle.
- `Contribution`, `Enrolment` et `Completion` : ce qu'une activité a apporté à une étape, l'acceptation d'un membre sous
  une équipe et l'abandon, une quête accomplie par occurrence et par sujet — le membre, l'équipe ou `community:<quest>`.
- `StepProgress`, `QuestProgress`, `Finish` et `ProgressCalculator` : une étape faite à la contribution qui atteint sa
  cible, des étapes ordonnées comptées à partir du moment où l'étape précédente a été faite, la quête accomplie avec sa
  dernière étape, et les membres dont l'activité a compté.
- `Evaluator` : le sujet que fait avancer l'activité d'un membre, le temps pendant lequel une quête enchaînée lui est
  ouverte, si l'activité d'un membre compte, et la progression d'un membre, d'une équipe ou de la communauté dans
  l'inscription de chaque membre.
- `QuestCompleted` et `QuestObserver` : une quête accomplie avec ses récompenses et les membres à qui elles vont, un
  duel gagné, un duel expiré.
- `QuestProjection` : une projection de `tilttek/activity` qui apporte chaque activité aux étapes qui l'acceptent tant
  que la quête est ouverte et que l'activité du membre compte, accomplit des quêtes et ouvre celles qui suivent, tranche
  les duels, reprend les contributions d'une activité annulée, et oublie une période avant une reconstruction sans
  annoncer de nouveau ce qui est accompli de nouveau. `QuestProjection::clearReplay()` oublie ce que la dernière
  réinitialisation a gardé pour la rejouer.
- `Quests` et `Erasure` : l'acceptation — sous une équipe pour une quête d'équipe —, l'abandon et la reprise, le statut
  et le tableau d'un membre, le journal des quêtes accomplies, et l'exportation et l'effacement d'un membre, `Erasure`
  disant ce que l'effacement d'un membre a retiré.
- `DuelStatus`, `Duel`, `DuelStanding` et `Duels` : des duels envoyés sous la clé de l'application, acceptés, refusés ou
  retirés, qui durent la durée de leur quête ou jusqu'à sa fermeture, des offres qui expirent, le balayage des duels
  dont le temps est écoulé, et où en est chaque camp.
- `ContributionStore`, `EnrolmentStore`, `CompletionStore` et `DuelStore`, avec `InMemoryContributionStore`,
  `InMemoryEnrolmentStore`, `InMemoryCompletionStore` et `InMemoryDuelStore` : des contributions écrites une seule fois
  par quête, étape et activité, lues par quête, membres et période ; des inscriptions par quête et par membre ; le
  journal des quêtes accomplies ; des duels par clé, ceux qui sont dus et ceux qui sont rouverts avant une
  reconstruction ; chacun avec son effacement d'un membre. Les implémentations en mémoire se vident avec `reset()`, pour
  un processus de longue durée.
- `QuestsException`, implémentée par `InvalidQuest`, `UnknownQuest`, `UnknownDuel` et `QuestRefused`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
