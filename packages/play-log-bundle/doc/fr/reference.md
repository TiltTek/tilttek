<!-- phil-dev source-sha256=92671bd40a52406940de4deac0ecafa4bfd6dcf73f6c03ef6f0496e9389ea582 -->
# Référence

Les classes, sous `Tilttek\PlayLogBundle`. Ce qui est marqué `@internal` peut changer à toute version.

| Classe | À quoi elle sert |
|---|---|
| `Application\PlayReader` | `play()`, `logged()`, `page()`, `count()`, `recentGames()`, `readsGroup()` : les parties telles qu'un membre peut les lire |
| `Application\Contract\PlayerAccess` | `member()`, `groups()` : qui regarde |
| `Application\Contract\PlayerDirectory` | `names()`, `companions()` : les membres |
| `Application\Contract\GameIndex` | `titles()`, `search()` : les jeux |
| `Application\Contract\PlayCatalog` | `page()`, `count()` : les parties d'une requête, une page à la fois |
| `Domain\Model\PlayRecord`, `SeatRecord`, `RefusalRecord` | Les lignes, à lire en DQL |
| `Infrastructure\Doctrine\DbalPlayStore` | Le stockage de `tilttek/play-log`, et le `PlayCatalog` |
| `Infrastructure\Privacy\PlayLogPrivacy` | Le module `tilttek_play_log` de `phil/privacy-bundle` |

Les parties, les places, les requêtes et les statistiques sont les classes de `tilttek/play-log`.

## Les routes

Leurs noms commencent par `tilttek_play_log_` :

| Route | Méthodes |
|---|---|
| `index`, `recorded`, `group`, `play`, `export` | GET |
| `statistics`, `group_statistics` | GET |
| `pending`, `declined` | GET |
| `add`, `game` | GET |
| `create`, `edit` | GET, POST |
| `confirm`, `decline`, `lift`, `delete` | POST |
| `css` | GET, publique |

## Les refus

| Code dans l'adresse | Quand |
|---|---|
| `stale` | La partie a changé depuis l'affichage de la page. |
| `refused` | La bibliothèque n'accepte pas le changement : un jeu caché, un membre qui a refusé. |
| `invalid` | Une valeur est hors de ses bornes. |
| `game` | Le catalogue n'a pas le jeu. |
| `unconfirmed` | La case qui confirme la suppression n'a pas été cochée. |

## Twig

| Fonction | Ce qu'elle donne |
|---|---|
| `play_log_kit(component)` | Le nom d'un composant du kit UX dans l'application. |
