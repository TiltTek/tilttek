<!-- phil-dev source-sha256=28bbdf3705174c0eeab6272caed2f97449030c03e1b101a147f76c5d04870a18 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/game-night-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `TilttekGameNightBundle` et sa configuration `tilttek_game_night` : le gestionnaire d'entités, les services de
  l'application, les lieux et la mise en page.
- `DbalNightStore`, le stockage de `tilttek/game-night` sur Doctrine : les soirées, leurs tables, leurs inscriptions et
  leurs votes, chaque soirée gardée à sa version.
- Les pages d'un membre : les soirées à venir et les siennes, une place seul ou avec un invité, la liste d'attente, une
  table et un vote.
- Les pages d'un animateur : un brouillon, sa publication, ses tables, les jeux proposés, qui s'assoit où, l'annulation,
  et une autre soirée comme une qu'il a animée.
- Les jeux suggérés pour une table ou un nombre de joueurs, parmi ceux du club et ceux que les membres peuvent apporter.
- Les parties jouées, envoyées au carnet de parties de l'application ; un formulaire envoyé deux fois envoie une seule
  partie.
- Les ports `NightAccess`, `MemberDirectory`, `VenueDirectory`, `GameIndex`, `ClubLibrary` et `NightCatalog`.
- Les événements de `tilttek/game-night`, distribués par le répartiteur d'événements de l'application ; un écouteur qui
  échoue est noté au journal et n'arrête pas les suivants.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`, et `NightForgetter` sans lui.
- Les textes des pages en anglais et en français.
- `phil/ux-kit-bundle` est exigé, avec ses recettes `alert`, `badge` et `button` déclarées : les pages les appellent par
  `phil_ux_kit()`.
- La recette dit de donner d'abord le catalogue de jeux : le conteneur ne se compile pas sans lui.
