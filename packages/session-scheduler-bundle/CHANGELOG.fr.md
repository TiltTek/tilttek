<!-- phil-dev source-sha256=0cad9abee5731a702c22db0563957a0ce0b19378f436f75d1a8b934896aa1f1c -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/session-scheduler-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `session_scheduler_title()`, la fonction Twig des titres et des liens de séances. Un gabarit de l'application qui
  remplace `session.html.twig` ou `_sessions.html.twig` la prend au lieu de `session_scheduler_day()`.

### Corrigé

- Plusieurs séances d'une campagne le même jour n'ont plus le même titre ni le même texte de lien : les deux donnent
  l'heure, et le décalage avec UTC quand un changement d'heure la répète.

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
