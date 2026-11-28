<!-- phil-dev source-sha256=9c7ef220489c28a04b807a396272d7a60e464df467175345e699cbea34d69884 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Point | Ce que l'application fournit | Où |
|---|---|---|
| `Contract\Game` | Un jeu : sa définition, sa mise en place, ses règles, les phases entrées, sa fin et ses vues | [Écrire un jeu](writing-a-game.md) |
| `Contract\LogStore` | Le stockage des journaux, la vérité de chaque table | [Conserver et publier](storing-and-publishing.md#le-magasin-de-journaux) |
| `Contract\StateCache` | Un cache des états courants | [Conserver et publier](storing-and-publishing.md#le-cache-détats) |
| `Contract\TablePublisher` | Comment les joueurs apprennent qu'une table a changé : Mercure, un WebSocket | [Conserver et publier](storing-and-publishing.md#la-publication) |
| `Contract\SeedDisclosure` | Si le journal d'une table terminée peut être montré maintenant, quand d'autres tables partagent son germe | [Journal et rejeu](log-and-replay.md#germes-que-des-tables-partagent) |

Chaque point est passé au constructeur de `Tables` ou de `Games` ; le moteur et `Tables` ne gardent aucun état propre
entre deux appels.
