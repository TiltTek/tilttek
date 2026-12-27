<!-- phil-dev source-sha256=b5397e3f8c4e6d38107e0bb466f8808afd2496279b3d730aef2c67a86e7d4c71 -->
# Référence

Les classes, sous `Tilttek\GameShelfBundle`. Ce qui est marqué `@internal` peut changer à chaque version.

| Classe | À quoi elle sert |
|---|---|
| `Application\Sharing` | `share()` : qui voit la ludothèque, la liste de souhaits et les jeux pour les soirées |
| `Application\CollectionImports` | `import()` : apporte un fichier de collection à une ludothèque |
| `Application\ImportReport`, `SyncRefusal` | Ce qu'une importation a fait, et pourquoi elle n'a pas été synchronisée |
| `Application\NightGames` | `of()` : les jeux que les membres peuvent apporter à une soirée |
| `Application\WishOrder` | `up()`, `down()` : déplace un souhait dans son niveau |
| `Application\ShelfForgetter` | `forget()` : retire la ludothèque d'un membre |
| `Application\Contract\ShelfAccess` | `member()`, `opens()` : qui regarde |
| `Application\Contract\MemberDirectory` | `names()` : les membres |
| `Application\Contract\GameIndex` | `titles()`, `search()` : les jeux |
| `Application\Contract\ShelfRegistry` | `showsAtNights()`, `showAtNights()`, `bringable()`, `delete()` : ce que le bundle garde à côté du stockage de la bibliothèque |
| `Domain\Model\ShelfRecord`, `CopyRecord`, `WishRecord`, `NoteRecord` | Les lignes, à lire en DQL |
| `Infrastructure\Doctrine\DbalShelfStore` | Le stockage de `tilttek/game-shelf`, et le `ShelfRegistry` |
| `Infrastructure\Night\MemberShelves` | Le `ShelfReader` de `tilttek/game-night` |
| `Infrastructure\Privacy\GameShelfPrivacy` | Le module `tilttek_game_shelf` de `phil/privacy-bundle` |

Les ludothèques, les exemplaires, les souhaits et les notes sont les classes de `tilttek/game-shelf`.

## Les routes

Leurs noms commencent par `tilttek_game_shelf_` :

| Route | Méthodes |
|---|---|
| `mine`, `wishes`, `notes`, `games`, `imported`, `export` | GET |
| `member`, `member_wishes` | GET |
| `copy_add`, `copy_edit`, `wish`, `note`, `sharing`, `import` | GET, POST |
| `mine_remove`, `copy_remove`, `wish_remove`, `note_remove` | GET pour confirmer, POST |
| `wish_up`, `wish_down` | POST |
| `css` | GET, publique |

## Les refus

| Code dans l'adresse | Quand |
|---|---|
| `stale` | La ludothèque a changé à chacun de cinq essais. |
| `refused` | Ce que le membre change n'est plus dans la ludothèque, ou elle est pleine : 5000 exemplaires, 1000 souhaits, 5000 notes. |
| `invalid` | Une valeur dépasse ses bornes. |

Un formulaire dit ses refus sur sa propre page, jamais dans l'adresse : ces trois-là, un jeu que le catalogue n'a plus
et un fichier de collection illisible.
