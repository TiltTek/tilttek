<!-- phil-dev source-sha256=78aea355228fac5b45bb9ef8333ed25daa4ec97e6049c3ccd31b1f600743813f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/kudos` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Modifié

- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

## 0.2.0-alpha - 2026-12-26

### Ajouté

- `Contract\KudosNotices`, qui garde les clés des remerciements que les observateurs ont encore à apprendre, avec
  `Notices\InMemoryKudosNotices` pour les tests et une application d'un seul processus.
- `Kudos::deliver()` annonce de nouveau un remerciement sur lequel un observateur a échoué, sans le redonner.

### Modifié

- `Kudos` prend un `Contract\KudosNotices` comme troisième argument, obligatoire, après l'horloge : l'application donne
  un magasin que ses processus partagent.
- Un observateur peut recevoir de nouveau le même `KudosGiven` : il ne traite chaque clé qu'une fois.

### Corrigé

- `Kudos::give()` ne perd plus un `KudosGiven` quand un observateur échoue, ou un observateur du journal : tous les
  observateurs sont essayés, la première exception est levée, et le même remerciement donné de nouveau sous sa clé
  annonce de nouveau l'événement ; un remerciement retiré ou effacé entre-temps n'est annoncé à personne (audit C27).

## 0.1.1-alpha - 2026-11-29

### Sécurité

- `Contract\GiverLock`, dernier argument du constructeur de `Kudos`, avec `Lock\InMemoryGiverLock` et
  `Lock\SymfonyGiverLock` : les plafonds sont vérifiés et le remerciement écrit sous un verrou du donneur, afin que deux
  requêtes du même donneur au même instant ne puissent plus franchir toutes deux le plafond quotidien ou la limite par
  receveur. Le verrou par défaut tient dans un seul processus ; une application servie par plusieurs processus passe
  `SymfonyGiverLock` sur un magasin qu'ils partagent, avec `symfony/lock`, suggéré.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Kudos` : des remerciements donnés par un membre à un autre avec l'un des messages fixes de l'application, au sujet
  d'un objet ou non, enregistrés comme activité du verbe `kudos.given` de `tilttek/activity` sous une clé
  d'idempotence — celle de l'application, ou une clé faite de la personne qui donne, de celle qui reçoit, du message, de
  l'objet et du jour de la personne qui donne — ; des remerciements donnés de nouveau sous leur clé renvoyés sans refus
  ni second événement.
- `Refusal` et `KudosRefused` : des remerciements refusés à soi-même, à une personne qui les décline, au-delà du plafond
  quotidien de la personne qui donne compté à partir de minuit dans son fuseau horaire, et au-delà de la limite par
  personne qui reçoit dans une période, les remerciements retirés compris ; `refusal()` et `remainingToday()` qu'un
  écran lit avant de donner.
- `Limits` : cinq remerciements par jour et trois au même membre en sept jours par défaut, chaque nombre de 1 à 100 et
  la période d'une heure à 366 jours.
- `Message` et `Messages` : la liste fermée des messages, jamais un texte libre, chacun avec un nom, une clé de
  traduction et un texte anglais ; six messages par défaut, et ceux de l'application ajoutés, remplacés ou retirés.
- La lecture : `received()` pour la seule personne qui reçoit et `given()` pour celle qui donne, en pages de `Thanks` du
  plus ancien au plus récent, les remerciements retirés laissés de côté ; `givenCount()`, les remerciements donnés par
  période, la mesure d'un badge ; aucun total des remerciements reçus, aucun classement.
- `withdraw()` par la personne qui donne et `cancel()` par un modérateur, chacun une entrée à part dans le journal ; un
  membre effacé par le journal, la personne qui reçoit oubliée sur les remerciements qu'elle a reçus.
- `Contract\KudosPreferences`, `Contract\MemberTimeZones` et `Contract\KudosObserver`, avec `Preferences\AcceptAll` et
  `TimeZone\SiteTimeZone` ; les événements `KudosGiven` et `KudosCancelled`, avec des identifiants seulement.
- Des exceptions sous une seule interface `KudosException` : `KudosRefused`, `UnknownMessage` et `InvalidKudos`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
