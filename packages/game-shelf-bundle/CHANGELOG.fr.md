<!-- phil-dev source-sha256=a5d0a9204a4cc417d4bc6a363f4a435f67b710c7d1e38d35bf27553cf1b7d9b4 -->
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
- L'importation d'une collection exportée de BoardGameGeek ou de RPGGeek, et les fichiers CSV d'une ludothèque. La
  synchronisation est refusée pour un fichier lu en partie : le rapport dit que rien n'a été retiré, et nomme la ligne en
  cause. Deux exemplaires d'un jeu ne retiennent rien. Un fichier qui dit 0 partie garde celles tapées dans une note.
- « Retirer tous mes exemplaires », avec une page qui demande de confirmer : un fichier vide ne vide jamais une
  ludothèque.
- Les ports `ShelfAccess`, `MemberDirectory`, `GameIndex` et `ShelfRegistry`.
- Les événements de `tilttek/game-shelf`, distribués par le répartiteur d'événements de l'application ; un écouteur qui
  échoue est noté au journal et n'arrête pas les suivants.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`, et `ShelfForgetter` sans lui.
- Les textes des pages en anglais et en français.
- La recette dit de donner d'abord le catalogue de jeux : le conteneur ne se compile pas sans lui.
