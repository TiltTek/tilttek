<!-- phil-dev source-sha256=b76664336e3b1671da19daf3a297e11812ad074422ba74646d95f0782daa9cd9 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/play-insights-bundle` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Modifié

- Exige `tilttek/badges` 0.5 et `tilttek/quests` 0.6, les versions mineures qu'ouvre leur branche principale, et aucune
  plus ancienne.

## 0.2.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Voir [Mise à niveau depuis la
0.1](doc/fr/installation.md#mise-à-niveau-depuis-la-01). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Sur MySQL et MariaDB, deux quêtes, badges, pistes ou étapes dont les codes diffèrent par la casse, `Chess` et `chess`,
  ne partagent plus un seul compte : les tables prenaient la collation par défaut du serveur, qui ignore la casse et
  les accents. `PlayInsightsTables::configure()` prend la plateforme de la connexion, que l'écouteur de schéma donne.

## 0.1.2-alpha - 2026-12-26

### Modifié

- Exige `tilttek/progression` 0.6, la version mineure que sa branche principale ouvre, et aucune plus ancienne.

### Sécurité

- Exige `phil/reporting-bundle` 0.4.5-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-22

### Corrigé

- Le dernier jour d'une période est juste autour d'un changement d'heure, quand l'horloge est dans un fuseau qui en a
  un : l'écart était d'une heure.

### Sécurité

- Exige `phil/reporting-bundle` 0.4.4-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-18

### Ajouté

- `PlayRecorder` : étapes de quête commencées, réussies et échouées, badges débloqués, niveaux atteints et dés lancés,
  comptés par jour dans le fuseau configuré ; aucune méthode ne prend un joueur, un membre ou une session.
- `PlayTallies` : l'observateur de `tilttek/quests`, `tilttek/progression` et `tilttek/badges` — une quête terminée
  compte ses étapes réussies, une montée de niveau les niveaux franchis, une attribution son badge —, qui ne lit jamais
  qui a joué ; il écoute le `QuestCompleted` de `tilttek/quests-bundle`.
- `TallyKey` : noms et parties sont des codes de 1 à 64 caractères ; une valeur qui a la forme d'un identifiant (UUID,
  ULID, 16 chiffres hexadécimaux ou 10 chiffres décimaux) ou une adresse courriel est refusée par `InvalidTally`.
- `PlayInsights` : complétion par étape de quête avec son taux de réussite, badges par jour, abandon par niveau
  (atteint moins atteint au niveau suivant) et dés par type, sur une période de `phil/reporting-bundle`.
- Quatre `SeriesSource` de `phil/reporting-bundle` : `tilttek_play_insights.quest_steps`, `.badges_by_day`,
  `.level_drop_off` et `.dice_rolled`, dans les 500 étiquettes et 24 séries d'un graphique.
- `DbalTallyStore` sur la table `tilttek_play_insights_tally`, sans colonne pour une personne ou une session, ajoutée
  au schéma que génère l'ORM ; deux premiers comptes d'une même clé en même temps comptent tous les deux.
  `InMemoryTallyStore` pour les tests.
- La configuration `store`, `connection` et `time_zone`.
- Le squelette du paquet, sa documentation en anglais et en français, `CONTRIBUTING.md`, `SECURITY.md` et
  `CODE_OF_CONDUCT.md`.
