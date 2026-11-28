<!-- phil-dev source-sha256=e8046903a1185016d9c4e967e99095dfa849d20663264751b9de591e99bd1d2c -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Point | Ce qu'une application donne | Où |
|---|---|---|
| `Contract\MiniGame` | Ses propres mini-jeux | [Écrire un mini-jeu](writing-a-mini-game.md) |
| `Contract\ScoreSink` | Où vont les scores des jeux quotidiens : ses classements, son journal d'activité | [Jeux quotidiens](daily-games.md#le-puits-de-scores) |
| `DailySeed` | Le secret de ses jeux quotidiens, tiré de sa configuration | [Jeux quotidiens](daily-games.md#la-graine-du-jour) |
| `DailySeedDisclosure` | Le fuseau horaire de ses jours et son horloge, donnés au `Tables` du moteur | [Jeux quotidiens](daily-games.md#vérifier-le-jeu-dune-journée) |
| `CellSymbols` | Les symboles de ses résultats partagés | [Partager un résultat](sharing.md#écrire-une-grille) |
| Les magasins de `tilttek/game-engine` | Le magasin des journaux, le cache d'états et l'éditeur de `Tables` | [Installation](installation.md#câbler-la-bibliothèque) |
| La célébration | Ce que joue une victoire, dans son interface | [Fins, records et historique](endings-and-history.md#le-ton-dune-fin) |

`DailyGames`, `MiniGames` et les jeux d'exemple ne gardent aucun état entre deux appels.
