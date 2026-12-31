<!-- phil-dev source-sha256=9ec5edac3683c2245d085fec3438c7afea7cc48eddc0e7bdf28366996dc5cbdf -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/fan-awards` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

**À la mise à niveau** : un magasin de l'application implémente `AwardStore::replaceCandidate()`, garde
`Nominee::$withdrawn` avec le titre, et laisse `saveCount()` remplacer le décompte de la même phase.

### Ajouté

- `FanAwards::correct()` et `withdrawTitle()` changent ou retirent le titre et la référence d'un candidat, dans chaque
  phase et dans les décomptes publiés, à part des bulletins. Effacer un votant laissait le titre qu'il avait ajouté, et
  rien ne permettait de le corriger.
- La documentation dit qu'un titre proposé est public et qu'un bulletin ne l'est pas, avec une phrase à montrer à côté
  du champ.

## 0.2.1-alpha - 2026-12-29

### Corrigé

- Une finale de 100 candidats à égalité qui offrait aussi « aucun prix » avait 101 options, une de plus que ce que
  `phil/poll` accepte : aucun bulletin n'était reçu, la phase ne pouvait pas être fermée, et l'édition restait en finale.
  Une catégorie dont la finale offre « aucun prix » prend maintenant 99 candidats, et `Refusal::TooManyCandidates`
  au-delà : « aucun prix » garde toujours sa place.
- Une édition déjà arrêtée là continue : `FanAwards::finalOptions()` donne ses 100 finalistes sans « aucun prix ».

## 0.2.0-alpha - 2026-12-26

### Modifié

- `FanAwards::advance()` prend la phase à fermer, `advance('2027', Phase::Nomination)` : le formulaire d'un organisateur
  envoie la phase qu'il montrait, une tâche planifiée celle qu'elle doit fermer.
- Un magasin de l'application implémente `Contract\AwardStore::exclusively()`, qui exécute un seul travail d'une
  édition à la fois, dans une transaction.

### Sécurité

- Un bulletin accepté est toujours compté : `vote()`, `propose()` et `advance()` s'exécutent un à la fois par édition,
  la phase relue sous le verrou. Un bulletin déposé pendant le décompte était accepté sans y figurer, et un bulletin
  écrit pendant la fermeture de la phase était perdu (audit C18).
- `advance()` demandé deux fois ferme une seule phase : le second appel est refusé avec `Refusal::WrongPhase` avant tout
  décompte, alors qu'il fermait la phase suivante avant que quiconque ait voté (audit C19).

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Edition`, `Category`, `Nominee` et `Phase` : une édition de 1 à 50 catégories, avec une demi-finale ou non ; par
  catégorie, de 1 à 10 candidats sur un bulletin de mise en nomination, de 2 à 20 demi-finalistes, 2 finalistes jusqu'au
  nombre de demi-finalistes, une méthode finale par classement de `phil/poll` et « aucun prix » ou non ; les candidats
  identifiés par une clé pour les bulletins, `no-award` réservé.
- `FanAwards` : des éditions créées à l'état de brouillon, des candidats proposés avant et pendant les mises en
  nomination, des bulletins de mise en nomination — de 1 jusqu'au nombre de la catégorie — et de demi-finale — un seul —
  avec des candidats inscrits à la main, et des bulletins finaux par classement ; un seul bulletin par votant, catégorie
  et phase, remplacé jusqu'à la fin de la phase ; les premiers candidats d'une catégorie ouverte inscrits un par un.
- L'admissibilité : `Contract\NomineeEligibility`, interrogé pour chaque candidat proposé ou inscrit, sa raison donnée
  au votant, et `Contract\VoterEligibility`, jamais un paiement ni un achat, avec `Eligibility\AnyNominee` et
  `Eligibility\AnyVoter` ; au plus 100 candidats par catégorie et par phase.
- `advance()` : chaque phase de vote comptée par `phil/poll` — le compte des choix pour les mises en nomination et la
  demi-finale, la méthode par classement de la catégorie pour la finale —, les listes courtes dans leur taille avec les
  égalités à la limite comprises et les candidats sans voix laissés de côté, les phases de moins de deux options passées
  sans vote.
- `PhaseCount` et `Results` : les gagnants, plusieurs en cas d'égalité, aucun quand « aucun prix » tient seul la
  première place ou que personne n'a voté ; `preview()` pour les organisateurs une fois le compte fait, `results()` pour
  tout le monde une fois les résultats annoncés, avec le compte détaillé de chaque phase.
- `erase()` : un votant oublié sur ses bulletins, qui restent, anonymes, dans les comptes.
- `Contract\AwardStore`, avec `Store\InMemoryAwardStore`.
- Des exceptions sous une seule interface `FanAwardsException` : `AwardRefused` avec son `Refusal`, `UnknownAward` et
  `InvalidAward`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
