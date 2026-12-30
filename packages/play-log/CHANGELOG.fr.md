<!-- phil-dev source-sha256=9f1645b6555eeb2abd4bb37283675e0b53eacc3de04464256be2950264c6762c -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/play-log` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

Les [notes de mise à niveau](UPGRADE.fr.md) donnent les étapes.

### Sécurité

- Une correction pouvait donner à un autre groupe une partie que ses membres avaient confirmée, et ce groupe lisait
  alors leurs noms sans leur accord. `PlayLog::correct()` remet maintenant ces places en attente quand la partie passe
  de sans groupe à un groupe, ou d'un groupe à un autre : l'observateur reçoit `SeatPending` et `SeatUnlinked`, et la
  partie compte de nouveau pour le membre dès qu'il confirme. La place du membre qui a enregistré la partie et celles
  que `PlayerConsent` permet pour le nouveau groupe restent confirmées. Une partie déjà passée à un autre groupe reste
  telle quelle.
- `PlayLog::confirm()` prend la version de la partie montrée au membre, et lève `PlayConflict` quand la partie n'y est
  plus : une confirmation pouvait valoir pour un groupe donné à la partie après que le membre l'a lue.
- Un accord donné d'avance valait pour tous les groupes : un membre qui avait accepté les parties d'un groupe était
  nommé à n'importe quel autre. Il vaut maintenant pour le groupe sur lequel `PlayerConsent` est interrogé.

### Modifié

- **Rupture :** `Contract\PlayerConsent::allows()` prend un troisième argument, `?string $group` : le groupe de la
  partie, ou null quand elle n'en a pas. `PlayLog` le donne quand il enregistre une partie et à chaque correction.

### Corrigé

- La documentation garde une seule partie quand `tilttek/game-night` envoie deux fois la même : son adaptateur lit
  `PlayedGame::$id`, nouveau dans la 0.2.0-alpha.

## 0.2.1-alpha - 2026-12-26

### Sécurité

- Exige `tilttek/game-catalog` 0.1.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Corrigé

- La documentation remet un journal d'activité d'accord avec une partie à chaque événement : sa recette manquait une
  correction du jeu qui garde les mêmes membres, et un membre retiré d'une partie, puis lié de nouveau.

## 0.2.0-alpha - 2026-12-18

Une correction qui nomme un membre ayant refusé sa place est refusée, et un
stockage lit le nouveau `PlayQueryKind::Declined`.

### Sécurité

- Une correction pouvait rendre une place que son membre avait refusée : le membre qui avait enregistré la partie le
  nommait de nouveau, et le consentement le liait d'un coup, ou sa place l'attendait de nouveau. `PlayLog::decline()`
  garde maintenant le membre dans `Play::$declined`, et une correction qui le nomme est refusée par `PlayRefused`, quel
  que soit le consentement, tant que le membre n'a pas levé son refus par `PlayLog::lift()` ; les refus d'une
  correction sont ceux de la partie gardée, les siens n'étant jamais lus (audit T-67).

### Ajouté

- `Play::$declined`, `Play::declinedBy()` et `Play::withDeclined()` : les membres qui ont refusé leur place, qui n'en
  détiennent aucune et sont donnés une fois ; `Play::seenBy()` ne montre à un lecteur autre que celui qui l'a
  enregistrée que son propre refus.
- `PlayLog::lift()` : le membre lève son refus ; lever un refus qui n'a pas été donné ne change rien.
- `PlayQuery::declinedBy()` et `PlayQueryKind::Declined` : les parties où le membre a refusé sa place.

### Modifié

- `PlayLog::forget()` retire les refus du membre après avoir rendu ses places anonymes, dans la même limite.

## 0.1.0-alpha - 2026-11-27

### Ajouté

- `Play` : une partie jouée une fois, son jeu du catalogue, le membre qui l'a notée, de 1 à 100 places, son résultat et,
  quand ils sont connus, sa date, ses minutes, son groupe et son lieu, bornés et vérifiés ; une date peut rester
  inconnue.
- `Seat` : un membre ou un joueur anonyme, avec un score et s'il a gagné ; `Seat::members()` et `Seat::guests()`.
- `Result` : compétitif, avec les gagnants marqués sur les places, une victoire coopérative, une défaite coopérative, ou
  inachevé.
- `PlayLog` : noter, corriger et supprimer une partie par le membre qui l'a notée, sur un jeu du catalogue qui n'est pas
  masqué ; il ne garde aucun état entre les appels.
- Les places liées à leurs membres seulement une fois confirmées : celle de la personne qui note tout de suite, celle
  d'un autre membre par `PlayLog::confirm()` ou par un `Contract\PlayerConsent`, rendue anonyme par `PlayLog::decline()`
  ; `Play::seenBy()` montre aux autres lecteurs les places non confirmées comme anonymes.
- `PlayLog::forget()` : un membre oublié par lots, les parties qu'il a notées supprimées et ses autres places rendues
  anonymes.
- `PlayQuery` et `PlayLog::plays()` : les parties d'un membre, en attente d'un membre, notées par un membre, ou d'un
  groupe, par jeu et par période, les plus récentes en premier, celles dont la date est inconnue en dernier.
- `PlayStatistics`, `Statistics`, `GameStatistics` et `PlayerStatistics` : les parties, les victoires, les parties
  inachevées, les minutes, les jeux, les membres avec qui on a joué et l'indice h d'un membre ou d'un groupe, calculés à
  la demande à partir d'au plus 10 000 parties.
- Les événements `PlayRecorded`, `PlayCorrected`, `PlayDeleted`, `SeatLinked`, `SeatPending` et `SeatUnlinked`, par
  identifiants seulement, annoncés une fois à un `Contract\PlayObserver`.
- `Contract\PlayStore`, gardé à une version et lu par requête, et `Store\InMemoryPlayStore` pour les tests.
- Les exceptions `InvalidPlay`, `PlayRefused`, `PlayNotFound` et `PlayConflict`, sous `PlayLogException`.
- Les adaptateurs du journal des parties d'une soirée de jeux et de l'historique des parties du catalogue, documentés.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
