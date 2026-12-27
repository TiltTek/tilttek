<!-- phil-dev source-sha256=f210e7500afd90e8e37e943e6c1c2111ee8f6def581fd44e1939043101fa8301 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/game-shelf-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `TilttekGameShelfBundle` et sa configuration `tilttek_game_shelf` : le gestionnaire d'entités, les services de
  l'application, les sortes de jeux importées et la mise en page.
- `DbalShelfStore`, le stockage de `tilttek/game-shelf` sur Doctrine : les ludothèques, leurs exemplaires, leurs
  souhaits et leurs notes, chaque ludothèque gardée à sa version.
- Les pages d'un membre : ses exemplaires par statut, sa liste de souhaits et son ordre, ses notes, une recherche dans
  le catalogue, et qui voit quoi. Une page qui fonctionne sans JavaScript demande de confirmer avant de retirer un
  exemplaire, un souhait ou une note.
- La ludothèque et la liste de souhaits d'un autre membre, dans la mesure où il les montre.
- Le choix de montrer ses jeux aux soirées, à part de la visibilité de la ludothèque, avec `NightGames` et un adaptateur
  pour `tilttek/game-night`.
- L'importation d'une collection exportée de BoardGameGeek ou de RPGGeek, dont la synchronisation est refusée pour un
  fichier lu en partie, et les fichiers CSV d'une ludothèque. Un fichier qui dit 0 partie garde celles
  tapées dans une note.
- Les ports `ShelfAccess`, `MemberDirectory`, `GameIndex` et `ShelfRegistry`.
- Les événements de `tilttek/game-shelf`, distribués par le répartiteur d'événements de l'application ; un écouteur qui
  échoue est noté au journal et n'arrête pas les suivants.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`, et `ShelfForgetter` sans lui.
- Les textes des pages en anglais et en français.
