<!-- phil-dev source-sha256=6f8d08b9230d9a4508d09234089011425ad6a3056a0372338e9fb78c2408e38f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/session-scheduler-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `session_scheduler_title()`, la fonction Twig des titres et des liens de séances. Un gabarit de l'application qui
  remplace `session.html.twig` ou `_sessions.html.twig` la prend au lieu de `session_scheduler_day()`.
- `ScheduleChanges::makeOn()` : un changement fait seulement tant que la séance est à la version qu'une page montrait.

### Corrigé

- Plusieurs séances d'une campagne le même jour n'ont plus le même titre ni le même texte de lien : les deux donnent
  l'heure, et le décalage avec UTC quand un changement d'heure la répète.
- Une ancienne page d'un maître de jeu déplaçait, reportait, confiait à un remplaçant ou annulait une séance que quelqu'un
  d'autre avait modifiée depuis, et effaçait les réponses données pour sa nouvelle date. Ces formulaires renvoient
  maintenant la version de la séance qu'ils montraient, et sont refusés, avec la raison, quand elle a changé : une réponse
  donnée entre-temps compte aussi.

Une application qui a remplacé `_confirmed.html.twig` y ajoute le champ caché `version`, dont le bouton qui annule une
séance a maintenant besoin : voir [Vos propres gabarits](doc/fr/screens.md#vos-propres-gabarits). Il n'y a aucune
migration.

## 0.1.0-alpha - 2026-12-26

### Ajouté

- `TilttekSessionSchedulerBundle` et sa configuration `tilttek_session_scheduler` : le gestionnaire d'entités, les
  services de l'application, le plafond de séances à venir, les rappels, la mise en page et le kit de composants.
- `DbalSessionStore`, le stockage de `tilttek/session-scheduler` sur Doctrine : les séries, leurs joueurs, leurs séances
  et les réponses, chacune gardée à sa version.
- `ScheduleChanges` : un changement fait en entier ou pas du tout, refait quand quelqu'un d'autre a modifié la séance,
  dont les événements partent une fois qu'il est gardé.
- Les pages d'un joueur : ses séances à venir, ses séries et sa réponse.
- Les pages d'un maître de jeu : une série, ses séances prévues à partir de sa règle, ajoutées, déplacées, reportées,
  confiées à un remplaçant, annulées ou marquées tenues, et des dates soumises aux membres.
- Les rappels, remis une fois par membre et par début par `tilttek:session-scheduler:remind`, que Symfony Scheduler
  lance toutes les cinq minutes.
- Une adresse de calendrier secrète par membre, dont le fichier iCalendar contient ses séances.
- Les ports `SessionAccess`, `CampaignDirectory`, `MemberDirectory`, `ReminderSender`, `ScheduleCatalog`,
  `ReminderLedger`, `FeedStore` et `UnitOfWork`.
- Les événements de `tilttek/session-scheduler`, distribués par le répartiteur d'événements de l'application ; un
  écouteur qui échoue est écrit au journal et n'arrête pas les suivants.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`, et `MemberForgetter` sans lui.
- Les textes des pages en anglais et en français.
