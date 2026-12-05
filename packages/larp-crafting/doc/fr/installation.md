<!-- phil-dev source-sha256=de9ea480971b167020737bd246a07f64270f125c6e18c20ca5b4cd8ce72de558 -->
# Installation

```sh
composer require tilttek/larp-crafting
```

Le paquet exige PHP 8.5 ou une version plus récente. Il dépend de `tilttek/crafting`, dont il emploie le livre de
recettes, l'artisan et l'inventaire ; de `phil/resource`, qui nomme le détenteur des objets — un personnage, un groupe ;
de `psr/clock`, l'horloge du temps de jeu ; et de `psr/event-dispatcher`, qui porte le début et la fin de chaque
fabrication jusqu'à l'application.

## Câblage

`LarpCrafter` prend cinq services :

| Argument | Quoi donner |
|---|---|
| `LarpRecipeBook` | Les recettes et leurs règles, lues au démarrage à partir de la configuration. |
| `Tilttek\Crafting\Contract\Inventory` | Les objets des détenteurs, tels que l'application les garde : le stock du jeu, le sac d'un personnage. `InMemoryInventory` dans les tests. |
| `JobStoreInterface` | Où vivent les fabrications : la base de données de l'application, ou `InMemoryJobStore` dans les tests. |
| `EventDispatcherInterface` | Le répartiteur PSR-14 qui reçoit `CraftStarted`, `CraftFinished` et `CraftInterrupted`. |
| `ClockInterface` | L'horloge PSR-20 qui compte le temps de jeu ; dans les tests, une horloge qu'on peut déplacer. |

```php
use Tilttek\LarpCrafting\CardSigner;
use Tilttek\LarpCrafting\ItemCards;
use Tilttek\LarpCrafting\LarpCrafter;
use Tilttek\LarpCrafting\LarpRecipeBook;

$crafter = new LarpCrafter(LarpRecipeBook::fromArray($configuration['crafting']), $inventory, $jobs, $dispatcher, $clock);
$cards = new ItemCards(new CardSigner($secret, $previousSecrets));
```

Chaque service est immuable et ne garde rien d'un appel à l'autre : une seule instance sert toutes les requêtes d'un
worker de longue durée. Le secret des cartes fait au moins 32 octets et vient des secrets de l'application, jamais du
fichier de configuration.
