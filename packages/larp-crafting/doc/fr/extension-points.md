<!-- phil-dev source-sha256=bd57ce2fd5facd900e4b03e3d9acb2efd1d15e16602d3a1aa86c28531ed166b9 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les modifier, et son CHANGELOG explique comment.

| Pour | Faites |
|---|---|
| Garder les fabrications | Implémentez `Contract\JobStoreInterface` sur la base de données de l'application, en enregistrant par-dessus la version, avec `Job::toArray()` et `fromArray()`. |
| Garder les objets | Implémentez `Tilttek\Crafting\Contract\Inventory` sur le stock du jeu ou les sacs des personnages ; il applique chaque fabrication d'un coup ou pas du tout. |
| Protéger des objets | Donnez à `LarpRecipeBook::fromArray()` une `ConsumptionPolicy` de `tilttek/crafting`. |
| Lire les compétences | Construisez `Skills` à partir de la fiche de personnage que garde l'application. |
| Réagir à une fabrication | Écoutez `CraftStarted`, `CraftFinished` et `CraftInterrupted` sur le répartiteur PSR-14 : affichez un compte à rebours, prévenez l'équipe. |
| Imprimer les cartes | Produisez le rendu de chaque `ItemCard` dans le gabarit propre à l'application. |
| Vérifier les cartes | Appelez `CardSigner::check()` derrière le limiteur de débit de l'application. |

## Ce que la bibliothèque ne fait pas

Elle n'affiche rien et n'imprime rien : l'application produit le rendu des plans, des comptes à rebours et des cartes.
Elle ne compte pas le temps de jeu autrement que par l'horloge qu'on lui donne : un GN en pause la nuit donne une
horloge qui s'arrête. Elle ne garde aucun nom de joueur, n'envoie aucun message et n'appelle aucun service. Elle ne
tire aucun résultat au hasard : une recette donne toujours ce qu'elle déclare.
