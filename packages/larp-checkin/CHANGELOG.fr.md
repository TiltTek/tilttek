<!-- phil-dev source-sha256=33ffe7a249869ec759757e1f23a4f9c2c9f5b6eb97cbfb9896f823e0a571dbb9 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-checkin` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `SiteRegister` prend l'instant où les portes de la partie ouvrent, `$opensAt` : un participant dont la dernière entrée
  est d'une partie passée, sous le même titre, n'est plus sur la liste de sécurité ni dans la présence que lit un don
  d'expérience. Celui que le registre croit encore à l'intérieur depuis ce temps-là, et qu'une porte de cette partie a
  refusé, est à vérifier. Sans cet instant, rien ne change.
- `Progression\ExperienceJournal` écrit un don dans le journal de `tilttek/activity`, que lit `tilttek/progression` :
  une activité par participant et par partie, jamais deux fois, et `cancel()` reprend celle d'un seul participant.
  `Progression\ExperienceSubjects`, que l'application implémente, donne le membre et le personnage de chaque
  participant, et `Progression\ExperienceReport` nomme ceux qui restent à régler. Les deux paquets sont suggérés, non
  exigés.

### Modifié

- Exige `phil/checkin-bundle` 0.6.1, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.
- Les dépendances de développement nomment `phil/resource`, les références des comptes pour lesquels les tests écrivent
  des récompenses.
- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

## 0.1.4-alpha - 2026-12-29

### Modifié

- Exige `phil/checkin` 0.4 et `phil/checkin-bundle` 0.6, et aucune plus ancienne : le premier dit quand une présence est
  à vérifier, et le poste du second avertit l'équipe quand un tel participant entre. **Ajoutez les cibles `toConfirm` et
  `confirm` à la page de vos portes** : voir [Une présence à vérifier](doc/fr/on-site.md#une-présence-à-vérifier).

### Corrigé

- La liste de sécurité garde un participant revenu avant que sa sortie, lue hors ligne, soit synchronisée :
  `SiteRegister::onSite()` l'omettait alors qu'il était sur le terrain. `Presence::$toVerify` dit qu'il est à vérifier,
  pour que l'écran le montre, et `Presence::mayBeOnSite()` est la règle de la liste.
- Un participant à l'intérieur dont la sortie a été refusée, son badge révoqué ou la porte pas la sienne, est à vérifier
  aussi : il est peut-être parti quand même.
- `EntryRulebook`, `EntryRules` et `ExperienceAward` sont relus quel que soit l'ordre de leurs clés. Le `jsonb` de
  PostgreSQL et le `JSON` de MySQL les rendent dans le leur, et la forme était refusée.
- [Sur le terrain](doc/fr/on-site.md) dit ce que la liste de sécurité demande aux portes : le titre du terrain lu aux
  portes du terrain seulement, son identifiant gardé quand un badge est réimprimé, et ce que l'équipe note d'une
  sortie refusée.

## 0.1.3-alpha - 2026-12-26

### Modifié

- Accepte `phil/checkin-bundle` 0.5, la version mineure qu'ouvre sa branche principale, ainsi que la 0.4.

## 0.1.2-alpha - 2026-12-22

### Modifié

- Exige `phil/checkin` 0.3 et `phil/checkin-bundle` 0.4, les versions mineures publiées le 2026-12-18, et aucune plus
  ancienne.
- Les dépendances de développement prennent `tilttek/quiz` 0.2, la version mineure publiée le 2026-12-18, et aucune plus
  ancienne.

### Sécurité

- Exige `tilttek/larp-rules-quiz` 0.1.1-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-16

### Modifié

- Exige `phil/checkin` 0.2 et `phil/checkin-bundle` 0.3, les versions mineures publiées le 2026-12-15, et aucune plus
  ancienne.

### Sécurité

- Exige `phil/checkin-bundle` 0.3.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Participant` et `Role` : qui tient un titre d'accès de la partie, avec des identifiants de 1 à 128 caractères ASCII
  imprimables, un rôle, une faction de 1 à 40 caractères sans guillemet ni barre oblique inverse ou aucune, la
  majorité et la décharge ; `Contract\Roster` et `Store\InMemoryRoster`, un titre et un participant chacun une fois.
- `LarpAttributes` : ce que les règles d'entrée lisent d'un participant, avec l'autorisation de
  tilttek/larp-rules-quiz sur les règles en vigueur ; toutes les clés pour un titre de personne.
  `CheckinBundle\LarpCredentialAttributes` : le `CredentialAttributes` de phil/checkin-bundle, sous
  `attributes['larp']`, les attributs d'un autre service gardés à côté.
- `EntryRules` : le questionnaire sur les règles, la décharge, la majorité, certains rôles et de 1 à 20 factions, écrits
  comme une règle ExpressionLanguage de 1 000 octets au plus ; `refusals()` d'accord avec elle ; `EntryRefusal` et ses
  explications.
- `EntryRulebook` : les règles de jusqu'à 100 points de contrôle ; `CheckinBundle\RulebookAdmissionRules` :
  l'`AdmissionRules` du bundle ; `EntryDesk` : pourquoi un titre ne
  peut pas passer un point de contrôle.
- `SiteRegister` et `Presence` : la liste de sécurité, la présence par rôle et chaque passage, lus dans le registre de
  phil/checkin 500 titres à la fois, pour une liste de 20 000 participants au plus.
- `AttendanceAwards` et `ExperienceAward` : de 1 à 10 000 points à tous ceux des rôles nommés qui sont venus, les
  joueurs par défaut, avec l'auteur, une raison de 500 caractères sur une ligne et l'instant en UTC ; `AwardRefused`
  pour un don à personne.
- Les formes stockées des règles et d'un don, version 1, chaque clé exacte, la place de chaque refus nommée.
- `Exception\LarpCheckinExceptionInterface`, `InvalidLarpCheckin` et `AwardRefused`.
- La cible de fuzz `entry-rules`, et le banc d'une partie de 5 000 participants.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
