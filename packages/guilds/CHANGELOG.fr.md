<!-- phil-dev source-sha256=88471cb802e9165e8967bf3cee78e90435a188c9c95d91d56cd2efb0a1783c4a -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/guilds` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Modifié

- Exige `tilttek/quests` 0.6, la version mineure qu'ouvre sa branche principale, et aucune plus ancienne.

## 0.2.0-alpha - 2026-12-26

### Ajouté

- `Goals::deliver()` annonce de nouveau un objectif atteint sur lequel un observateur a échoué.

### Modifié

- Un magasin de l'application implémente `Contract\GuildStore::handOver()`, qui cède une guilde en une seule écriture.
- Un magasin de l'application implémente `Contract\GoalStore::reach()`, `undelivered()` et `markDelivered()`, qui
  gardent l'événement d'un objectif atteint jusqu'à ce que ses observateurs l'aient pris.
- Un observateur peut recevoir de nouveau le même `GoalReached` : il ne traite chaque objectif qu'une fois, d'après sa
  clé.

### Corrigé

- `Guilds::approve()` vérifie que la guilde a de la place avant de retirer la demande : une demande refusée avec
  `Refusal::Full` reste en attente (audit C21).
- `Goals::contribute()` ne perd plus un `GoalReached` quand un observateur échoue : tous les observateurs sont essayés,
  la première exception est levée, et la même contribution refaite sous sa clé annonce de nouveau l'événement (audit
  C26).

### Sécurité

- `Guilds::erase()` n'annonce plus aux observateurs l'identifiant du membre qu'elle efface : `Change::Withdrawn` et
  `Change::Left` s'annoncent avec un membre null (audit A5).
- `Guilds::transfer()` cède la guilde en une seule écriture : un échec à mi-chemin ne la laisse plus sans fondateur, ni
  deux passations simultanées avec deux ; la seconde est refusée avec `Refusal::NotAllowed` (audit C22).

## 0.1.2-alpha - 2026-12-22

### Modifié

- Les dépendances de développement prennent `tilttek/leaderboards` 0.4, la version mineure publiée le 2026-12-16, et
  aucune plus ancienne.

### Sécurité

- Exige `tilttek/quests` 0.5.1-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-16

### Modifié

- Exige `tilttek/quests` 0.4, la version mineure publiée le 2026-12-15, et aucune plus ancienne.
- Les dépendances de développement prennent `tilttek/leaderboards` 0.3, la version mineure publiée le 2026-12-15, et
  aucune plus ancienne.

### Sécurité

- `Goals::contribute()` vérifie l'appartenance avant de rendre une contribution déjà comptée sous sa clé : un ancien
  membre, ou n'importe qui d'autre, qui rejoue une clé connue est refusé (`Refusal::NotMember`) et ne lit plus le
  total ni les contributeurs de l'objectif ; la reprise d'un membre répond toujours une fois l'objectif terminé (audit
  T-89).
- Exige `tilttek/quests` 0.5.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Guild`, `Admission` et `Metadata` : une guilde sous la référence de l'application, ouverte ou sur demande, avec un
  nom de 1 à 100 caractères, une capacité de 2 à 1000 membres — 50 par défaut — et au plus 20 entrées de métadonnées.
- `Role`, `Membership` et `JoinRequest` : un seul fondateur, des administrateurs et des membres, chacun depuis un
  moment ; des demandes qui attendent le fondateur ou un administrateur.
- `Guilds` : fonder, rejoindre tout de suite une guilde ouverte et demander à rejoindre une guilde sur demande, retirer
  sa demande, approuver et refuser les demandes, quitter — le fondateur confie d'abord la guilde à un autre —, retirer —
  le fondateur n'importe qui d'autre, un administrateur des membres seulement —, promouvoir, rétrograder, confier la
  guilde, mettre à jour — jamais sous le nombre de membres qu'elle compte — et dissoudre ; personne n'est retiré pour
  inactivité.
- La lecture : une guilde, une adhésion, les membres par rôle puis par arrivée, leurs références pour une équipe ou un
  cercle, les guildes d'un membre ; l'effacement d'un membre, une guilde qu'il a fondée passée à son plus ancien
  administrateur ou membre, ou dissoute avec son seul membre.
- `Limits` : les guildes par membre, demandes comprises, les demandes en attente par guilde et les objectifs ouverts par
  guilde, par défaut 10, 100 et 10.
- `Goals`, `Goal`, `Contribution` et `GoalProgress` : la piste de groupe, un objectif de 1 à 1 000 000 000 de points
  qu'ouvre un administrateur, avant une échéance ou non, que les contributions des membres font avancer ensemble,
  comptées une seule fois sous une clé, jusqu'à ce qu'il soit atteint, fermé ou passé son échéance ; le total, les
  contributeurs et la propre part de chaque membre, sans classement ; les points gardés quand un membre quitte ou est
  effacé.
- `GuildTeamMembership` : les guildes comme équipes des quêtes d'équipe de `tilttek/quests` ; les références des membres
  comme cercle de `tilttek/leaderboards`, suggéré.
- `Contract\GuildStore` et `Contract\GoalStore`, avec `Store\InMemoryGuildStore` et `Store\InMemoryGoalStore`.
- `Contract\GuildObserver`, averti par `GuildChanged` et `GoalReached`, avec des identifiants seulement.
- Des exceptions sous une seule interface `GuildsException` : `GuildRefused` avec son `Refusal`, `UnknownGuild` et
  `InvalidGuild`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
