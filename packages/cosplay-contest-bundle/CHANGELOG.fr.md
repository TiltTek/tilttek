<!-- phil-dev source-sha256=987a9cb4d3767b7dd0832cab0c354a74ff3859c0355878e987071b3ae430af1e -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/cosplay-contest-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Unreleased

La prochaine version est la 0.1.0-alpha.

### Added

- `TilttekCosplayContestBundle` et sa configuration `tilttek_cosplay_contest` : le gestionnaire d'entités, les services
  de l'application, le secret des votes et le gabarit.
- `DbalShowStore`, les concours sur Doctrine : chaque changement d'un concours attend le précédent.
- Les pages où un membre s'inscrit, seul ou en groupe, corrige l'inscription, la quitte ou la retire.
- Les réglages d'un concours, ses divisions, ses inscriptions et leur fichier CSV, et ses juges.
- L'ordre de passage, tiré d'une graine, changé à la main et publié avec ses heures.
- La grille des juges sur `phil/proposal-review`, et les inscriptions qu'ils laissent aux autres.
- Le vote du public, un par badge, par son code QR ou son code tapé.
- Les prix, lus par l'équipe, puis annoncés avec la célébration du kit UX.
- Les ports `ContestAccess`, `ContestantDirectory`, `BadgeReader`, `MusicLibrary` et `ShowStore`.
- Les événements `EntryRegistered`, `EntryPromoted`, `EntryWithdrawn`, `RunningOrderPublished` et `AwardsAnnounced`.
- Un refus quand quelqu'un a changé l'inscription ou les réglages depuis l'ouverture du formulaire.
- Une ligne au journal pour un écouteur qui échoue : le changement est gardé, et le membre reçoit sa réponse.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`.
- Les textes des pages en français et en anglais.
