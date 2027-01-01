<!-- phil-dev source-sha256=c9ed3ae3b89b3c98e0db2c20ecd5234ecbbbb846d89e9b3273d018ab65f890f3 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/tournament` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

### Ajouté

- `Event\TournamentFinished::$replaced` et `displaced()` : après une correction, le podium que le nouveau remplace, et les
  participants qui ont perdu leur place, pour dire à l'organisateur quels prix regarder. Rien n'est repris.
- `TournamentState::$told`, le dernier podium annoncé, qu'un `TournamentStore` à vous garde et rend : sans lui, une
  correction qui fait rejouer la finale ne dit plus quel podium a été remplacé.

## 0.2.0-alpha - 2026-12-29

### Sécurité

- `tilttek/rating` avant la 0.2 est refusé : une relecture de ses cotes défaisait ce qui avait changé pendant qu'elle
  tournait, et rendait publique une cote que son membre avait cachée.
- Une table en conflit garde sa première saisie et la dernière saisie contraire de chaque personne : un participant qui
  envoyait résultat après résultat faisait grossir l'état du tournoi sans limite.

### Ajouté

- `ScheduledGame::$outcome` : l'issue du match, ou le forfait à venir d'un match de poule contre un participant qui
  s'est retiré.

### Modifié

- **Rupture** : `TournamentState` a deux champs de plus, `entrants` et `over`, qu'un `TournamentStore` à vous garde et
  rend ; sans `entrants`, lire une étape commencée après la première lève `InvalidTournament`, et sans `over`, un
  tournoi terminé ne le dit pas.
- **Rupture** : `Event\TournamentFinished::$winner` est nul quand le tournoi se termine sans champion.
- Un conflit en attente dans n'importe quelle ronde retient la ronde suivante et la fin du tournoi, et non plus
  seulement un conflit de la dernière ronde.
- La documentation dit que les tables de poule à venir d'un participant qui s'est retiré sont publiées, et que ce sont
  des forfaits.
- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Corrigé

- Les participants d'une étape sont fixés quand sa première ronde est publiée : un finaliste qui se retirait était
  remplacé par le troisième, qui pouvait être champion sans avoir joué.
- Dans une élimination, le gagnant est la personne à la table publiée : quand un organisateur échangeait les côtés,
  c'est l'autre qui continuait. **Rupture** : `publishRound()` refuse d'autres paires que celles du tableau.
- Un résultat corrigé ou tranché dans une étape précédente change son classement, jamais les participants d'une étape
  déjà commencée : `Recording::$qualifiers` donne les qualifiés qu'il aurait envoyés. Dans un tableau, un résultat qui
  change qui joue un match déjà joué est refusé, par `resolve()` et `record()` aussi, et un match publié mais pas joué
  reçoit son nouveau participant ; le tournoi est rouvert si sa finale est alors à jouer.
- Une étape où il reste moins de participants que de places qualificatives ne bloque plus le tournoi, et ne fait plus
  échouer sa lecture : les personnes retirées comblent les places qui restent, et perdent par forfait.
- Une finale perdue par forfait des deux côtés termine le tournoi, sans champion ; il restait ouvert pour toujours, et
  une finale corrigée ainsi gardait son ancien champion. Une étape que tout le monde a quittée le termine aussi.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Tournament`, `Stage` et `Scoring` : un tournoi de 2 à 512 participants connus par des identifiants opaques, de 1 à 4
  phases — rondes suisses, poules en une ou deux manches, un tableau à élimination directe en dernier —, une notation en
  nombres entiers, jusqu'à 8 critères de départage dans l'ordre, et un germe publié.
- `Tournaments` : le service qui lance un tournoi avec son premier ordre, prépare chaque ronde avec ses raisons avant sa
  publication, la publie telle que préparée ou installée autrement, déplace une ronde sans changer son numéro, donne le
  classement d'une phase ou d'une poule, le tableau, le programme d'un participant avec ses repos et les rondes prévues,
  et pourquoi deux participants se rencontrent dans une ronde ou non.
- Les résultats entrés une seule fois par table : le même résultat de nouveau ne change rien, un résultat contraire
  attend le `resolve()` d'un organisateur ; `correct()` change un résultat passé et renvoie comment le classement a
  bougé ; des points de mission à côté de la victoire.
- `withdraw()` : un participant qui se retire n'est plus apparié, ses tables restées sans résultat sont des forfaits, et
  il ne se qualifie jamais ; dans un tableau, une victoire par forfait.
- `Swiss\SwissPairer` : des rondes suisses par groupes de pointage selon les règles de la FIDE prises comme référence
  écrite — aucune revanche ni second exempt tant qu'un autre appariement les évite, moitié haute contre moitié basse,
  couleurs alternées, revanches avec les couleurs inversées —, exact jusqu'à 16 participants, une recherche bornée
  au-delà, déterministe.
- `RoundRobin\BergerTable` et `RoundRobin\Pools` : des poules selon les tables de Berger, un repos à chaque ronde d'une
  poule impaire montré dans le programme, une manche retour avec les couleurs inversées, et des poules remplies en
  serpentin selon la tête de série.
- `Elimination\Bracket` et `Elimination\BracketState` : un tableau à élimination directe selon les têtes de série, des
  exempts au premier tour, préparé avant que les qualifiés de la phase précédente soient connus.
- `Tiebreak\Tiebreakers` : `buchholz`, `buchholz-cut-1`, `buchholz-cut-2`, `sonneborn-berger`, `head-to-head`, `wins`,
  `mission-points`, et les critères de départage qu'ajoute une application ; les égalités restantes départagées par le
  tirage du germe publié.
- `Contract\SeedingSource`, `Seeding\FixedSeeding` et `Seeding\RatingSeeding`, qui lit les cotes de `tilttek/rating`,
  suggéré.
- `Event\TournamentFinished` : le gagnant et le podium, renvoyés à la fin du tournoi et de nouveau quand une correction
  change le podium.
- `Contract\TournamentStore`, qui garde chaque tournoi à une version, et `Store\InMemoryTournamentStore` pour les tests.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README ; des tests de propriétés et des bancs
  d'essai des appariements.
- `composer.json`, `phil-dev.php`, `composer-dependency-analyser.php`, `CONTRIBUTING.md`, `SECURITY.md` et
  `CODE_OF_CONDUCT.md`.
