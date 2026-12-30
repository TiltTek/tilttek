<!-- phil-dev source-sha256=5691f797df1dd7625fda13ce1e8d1bbc7ba4ddd3326b290c76eed83fac9bb8c1 -->
# Référence

| Type | Rôle |
|---|---|
| `TilttekDiceTowerBundle` | Le bundle : sa configuration et ses services |
| `Domain\Model\TowerDrop` | Un jet déposé dans la tour d'une table : sa position dans cette tour, la table, le jet, le lanceur et le moment, en UTC |
| `Domain\Model\TowerCursor` | Le curseur de la tour d'une table : sa dernière position et la génération de son sujet |
| `Domain\Contract\TowerDropRepository` | Le journal des tours et le curseur de chaque table |
| `Application\DiceTower` | Jets déposés, entrées lues dans l'ordre, entrées manquées relues, dépôts d'un lanceur effacés, sujet renouvelé |
| `Application\TowerEntry` | Une entrée telle que tous les joueurs de la table la voient, et sa charge utile |
| `Application\TowerPage` | Les entrées qui suivent une position, et si d'autres les suivent |
| `Application\RollSummary` | Le résumé borné d'un jet enregistré |
| `Application\TowerTopics` | Le sujet de la tour de chaque table, à sa génération courante |
| `Application\TowerRelays` | Remet chaque entrée aux relais, immédiatement ou par un bus |
| `Application\Message\RelayDrop`, `Application\RelayDropHandler` | Le message d'un relais, avec la table et la position, et son *handler* |
| `Application\Contract\TableAccess` | Si le spectateur courant peut regarder une table |
| `Application\Contract\TableDepartures` | Nomme les événements qui retirent un accès à des tables, dont le sujet est alors renouvelé |
| `Application\Contract\TowerPublisher` | Pousse chaque nouvelle entrée aux spectateurs, et les avertit d'un sujet renouvelé |
| `Application\Contract\TowerRelay` | Porte chaque nouvelle entrée vers un autre canal |
| `Application\NoTableAccess`, `Application\NoTowerPublisher` | Personne ne peut regarder ; rien n'est poussé |
| `Infrastructure\Doctrine\BinaryKeysListener` | Ce que nomme l'application en `utf8mb4_bin` sur MySQL et MariaDB, au `loadClassMetadata` de l'ORM |
| `Infrastructure\Doctrine\DoctrineTowerDropRepository` | Le journal dans Doctrine |
| `Infrastructure\Memory\InMemoryTowerDropRepository` | Le journal en mémoire, pour les tests |
| `Infrastructure\Mercure\MercureTowerPublisher` | Pousse chaque entrée sur le sujet privé de sa table |
| `Infrastructure\Mercure\TowerSubscriptions` | L'abonnement d'un spectateur autorisé, et son témoin d'autorisation |
| `Infrastructure\Http\TowerEntriesController` | La route des entrées manquées, et de l'abonnement au sujet courant |
| `Infrastructure\Twig\DiceTowerExtension` | `dice_tower()`, `dice_tower_topic()` et `dice_tower_kit()` |
| `Infrastructure\Twig\TowerView` | Ce que la surcouche montre d'une entrée |
| `Infrastructure\Twig\KitComponents` | Les noms des composants du kit UX, et les recettes dont la surcouche a besoin |
| `Infrastructure\DependencyInjection\TowerServices` | Enregistre les services |
| `Infrastructure\DependencyInjection\KitSubdirectoryPass` | Nomme les composants du kit d'après le sous-répertoire du Toolkit, sauf si `kit_subdirectory` le dit |

| Service | Public |
|---|---|
| `Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository` | oui, un alias du journal du stockage |
| `Tilttek\DiceTowerBundle\Application\DiceTower` | oui |
| `Tilttek\DiceTowerBundle\Application\TowerTopics` | oui |
| `Tilttek\DiceTowerBundle\Application\Contract\TableAccess` | non, un alias de `table_access` ou de `NoTableAccess` |
| `Tilttek\DiceTowerBundle\Application\Contract\TowerPublisher` | non, un alias de `MercureTowerPublisher` |
| `Tilttek\DiceTowerBundle\Application\TowerRelays` | non |
| `Tilttek\DiceTowerBundle\Application\RelayDropHandler` | non, avec `message_bus` |
| `Tilttek\DiceTowerBundle\Infrastructure\Mercure\TowerSubscriptions` | oui |
| `Tilttek\DiceTowerBundle\Infrastructure\Http\TowerEntriesController` | oui |
| `Tilttek\DiceTowerBundle\Infrastructure\Twig\DiceTowerExtension` | oui, avec Twig |

| Route | Chemin |
|---|---|
| `tilttek_dice_tower_entries` | `GET /dice-tower/{table}/entries?after={position}` |

La route répond `{"entries": […], "more": false, "hub": "…"}` : les entrées, si d'autres les suivent, et l'adresse où
s'abonner, nulle sans hub.

| Ressources | Ce qu'elles sont |
|---|---|
| `assets/src/tower_controller.js` | Le contrôleur `tilttek--dice-tower-bundle--tower` |
| `assets/src/lib/entries.js` | L'ordre, les mots et l'adresse des entrées |
