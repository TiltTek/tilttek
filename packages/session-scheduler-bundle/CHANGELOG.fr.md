<!-- phil-dev source-sha256=45c2191dfef76649a6e2451e4473d537a65f20ffbe2c97d6edd643ac77cbef14 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/session-scheduler-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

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
