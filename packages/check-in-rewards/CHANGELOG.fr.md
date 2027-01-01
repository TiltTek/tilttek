<!-- phil-dev source-sha256=c6a0b40a43d8f89a8e3975da90b763a84d30c92579e5ec5e4e82519c7fecd190 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/check-in-rewards` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

**À la mise à niveau** : reconstruisez les projections des badges et des quêtes dont les critères viennent
d'`AttendanceCriterion`, avec `tilttek:activity:rebuild`, après les migrations de `tilttek/badges-bundle` 0.5 et de
`tilttek/quests-bundle` 0.6. La reconstruction retire un badge reçu à tort.

### Modifié

- **Rupture :** `toBadgeCriterion()` et `toQuestStep()` écrivent un critère `distinct` sur `attendance.recorded`, que
  lisent `tilttek/badges` 0.5 et `tilttek/quests` 0.6 ; les versions plus anciennes sont refusées.
- Les dépendances de développement demandent `phil/checkin-bundle` 0.6.1, qui porte un correctif de sécurité, et aucune
  version plus ancienne.
- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

### Corrigé

- Les critères de présence comptent les admissions de leur période, puis les séances, jours, lieux ou semaines
  différents : l'ordre d'arrivée des lectures ne joue plus, et sans événement un lieu vu à deux événements compte une
  fois.
- Le résumé des présences d'un membre sans événement compte une seule fois un jour ou un lieu vu à deux événements.
- Le guide dit que les semaines d'un résumé sont celles de tous les événements.

## 0.1.3-alpha - 2026-12-29

### Modifié

- Les dépendances de développement acceptent `phil/checkin-bundle` 0.5, la version mineure qu'ouvre sa branche
  principale, ainsi que la 0.4.
- Accepte `phil/checkin` 0.4 et `phil/checkin-bundle` 0.6, les versions mineures publiées avec lui, en plus des
  précédentes.

## 0.1.2-alpha - 2026-12-22

### Modifié

- Les dépendances de développement prennent `tilttek/quests` 0.5, la version mineure publiée le 2026-12-16, et aucune
  plus ancienne.
- Les dépendances de développement prennent `phil/checkin-bundle` 0.3.1-alpha, la version corrective publiée le
  2026-12-16, et aucune plus ancienne.
- Exige `phil/checkin` 0.3, la version mineure publiée le 2026-12-18, et aucune plus ancienne.

## 0.1.1-alpha - 2026-12-16

### Modifié

- Les dépendances de développement prennent `tilttek/quests` 0.4, la version mineure publiée le 2026-12-15, et aucune
  plus ancienne.
- Exige `phil/checkin` 0.2, la version mineure publiée le 2026-12-15, et aucune plus ancienne.
- Les dépendances de développement prennent `phil/checkin-bundle` 0.3, la version mineure publiée le 2026-12-15, et
  aucune plus ancienne.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `AttendanceRecorder`, appelé avec l'identifiant d'un passage depuis un écouteur de l'événement `CheckInRecorded` de
  `phil/checkin-bundle` ou depuis un message : une admission — résultat admis, sans conflit —, lue telle que la garde le
  registre des enregistrements de `phil/checkin`, enregistrée une seule fois dans le journal de `tilttek/activity` sous
  l'identifiant du passage, avec la première admission du membre à la séance, le jour, au lieu et dans la semaine,
  chacune une seule fois sous une clé tirée de ce qui la rend unique ; les jours et les semaines ISO dans le fuseau
  horaire de l'événement ; un moment jamais postérieur à la réception par le serveur.
- `Contract\PresenceResolver` et `Presence` : ce que l'application dit d'un enregistrement — membre, séance, événement,
  lieu, volet, fuseau horaire —, null pour une admission qui ne récompense personne, comme un membre effacé.
- `AttendanceVerbs` : les verbes qu'enregistre la bibliothèque, et leur motif `attendance.*`.
- `AttendanceCriterion` : des séances — un passeport de convention —, chaque jour d'un événement, des lieux distincts,
  un lieu découvert et des semaines de présence sans pénalité pour une semaine manquée, écrits pour le `CriterionReader`
  de `tilttek/badges` et le `QuestReader` de `tilttek/quests`.
- `AttendanceReader` et `AttendanceSummary` : les séances, les jours, les lieux et les semaines distincts d'un membre,
  lus par ce seul membre ; aucun classement de la présence.
- `Exception\CheckInRewardsException`, `InvalidPresence`, `InvalidCriterion` et `AccessDenied`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
