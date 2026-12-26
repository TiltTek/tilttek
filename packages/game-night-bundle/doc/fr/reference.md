<!-- phil-dev source-sha256=ca2ce6e5778fa22864e9208f715e3b1447b4466869a62a5468a01d7994902cdf -->
# Référence

Les classes, sous `Tilttek\GameNightBundle`. Ce qui est marqué `@internal` peut changer à toute version.

| Classe | À quoi elle sert |
|---|---|
| `Application\NightReader` | `night()`, `run()`, `runs()`, `meets()`, `runBy()`, `upcoming()`, `page()`, `count()` : les soirées telles qu'un membre peut les lire |
| `Application\NightForgetter` | `forget()` : retire un membre de toutes les soirées |
| `Application\NightQuery` | `upcoming()`, `signedUp()`, `hostedBy()`, `all()`, `naming()` : quelles soirées lire |
| `Application\Contract\NightAccess` | `member()`, `plans()`, `manages()` : qui regarde |
| `Application\Contract\MemberDirectory` | `names()`, `hosts()` : les membres |
| `Application\Contract\VenueDirectory` | `names()`, `open()` : les lieux |
| `Application\Contract\GameIndex` | `titles()`, `search()` : les jeux |
| `Application\Contract\ClubLibrary` | `games()` : les jeux du club |
| `Application\Contract\NightCatalog` | `page()`, `count()`, `delete()` : les soirées d'une requête, une page à la fois |
| `Domain\Model\NightRecord`, `TableRecord`, `RegistrationRecord`, `CandidateRecord` | Les lignes, à lire en DQL |
| `Infrastructure\Doctrine\DbalNightStore` | Le stockage de `tilttek/game-night`, et le `NightCatalog` |
| `Infrastructure\Privacy\GameNightPrivacy` | Le module `tilttek_game_night` de `phil/privacy-bundle` |

Les soirées, les tables, les inscriptions et les suggestions sont les classes de `tilttek/game-night`.

## Les routes

Leurs noms commencent par `tilttek_game_night_` :

| Route | Méthodes |
|---|---|
| `index`, `mine`, `hosted`, `night`, `suggestions` | GET |
| `manage`, `games` | GET |
| `plan`, `again`, `table_add`, `table_edit`, `played` | GET, POST |
| `register`, `withdraw`, `sit`, `vote`, `unvote` | POST |
| `publish`, `cancel`, `delete`, `table_remove`, `seat`, `unregister`, `propose`, `drop` | POST |
| `css` | GET, publique |

## Les refus

| Code dans l'adresse | Quand |
|---|---|
| `stale` | La soirée a changé pendant chacun des dix essais. |
| `refused` | La bibliothèque n'accepte pas le changement : la soirée a commencé, ou est annulée. |
| `signup` | La soirée est fermée, sa liste d'attente est pleine, ou l'inscription a déjà changé. |
| `seat` | La table n'a pas la place, ou le membre n'en a pas à la soirée. |
| `table` | Les places prises n'auraient plus de siège. |
| `publish` | La soirée n'est pas un brouillon, n'a aucune table ou a commencé. |
| `invalid` | Une valeur est hors de ses bornes. |
| `game` | Le catalogue n'offre pas le jeu. |
| `unconfirmed` | La case qui confirme le changement n'a pas été cochée. |

Une partie jouée qui est refusée le dit sur son formulaire, jamais dans l'adresse.

## Twig

| Fonction | Ce qu'elle donne |
|---|---|
| `game_night_kit(component)` | Le nom d'un composant du kit UX dans l'application. |
