<!-- phil-dev source-sha256=3bfa3f120310ef35853f1ff4577dfeaa9333f710760585524d3d4e6e8111c0f1 -->
# Référence

Chaque type public du paquet, avec son rôle.

## Écrire les recettes

| Type | Rôle |
|---|---|
| `LarpRecipeBook` | Le `RecipeBook` de `tilttek/crafting` et les règles de ses recettes, lus de valeurs simples et réécrits en valeurs simples. |
| `LarpRecipe` | Les règles d'une recette : compétences, atelier, minutes par répétition, fenêtre. |
| `SkillRequirement` | Une compétence que demande une recette, à un niveau de 1 à 20. |
| `CraftingWindow` | `Field`, `Downtime` ou `Both`. |

## Fabriquer

| Type | Rôle |
|---|---|
| `LarpCrafter` | Donne un aperçu, énumère les recettes démarrables, démarre, récupère et interrompt les fabrications sous une clé. |
| `LarpPlan` | Le plan de `tilttek/crafting`, les règles, l'admissibilité et les minutes d'une fabrication. |
| `Skills` | Les compétences d'un personnage et leurs niveaux. |
| `CraftingContext` | Sur le terrain ou entre deux GN, à un atelier ou à aucun. |
| `Eligibility` | Si un personnage peut fabriquer une recette ici, et les raisons du refus. |
| `Job` | Une fabrication sous sa clé, immuable et versionnée, avec sa forme stockée. |
| `JobState` | `Running`, `Finished` ou `Interrupted`. |

## Cartes d'objet

| Type | Rôle |
|---|---|
| `ItemCards` | Imprime les cartes d'une fabrication terminée, une par objet donné. |
| `ItemCard` | Une carte : numéro de série, objet, étiquettes, fabrication, expiration, code. |
| `CardSigner` | Signe et vérifie les codes sous le secret du jeu et jusqu'à quatre anciens. |
| `CardCheck` | `Valid`, `Expired` ou `Invalid`. |

## Stockage

| Type | Rôle |
|---|---|
| `Contract\JobStoreInterface` | Où vivent les fabrications, enregistrées par-dessus leur version. |
| `Store\InMemoryJobStore` | Les fabrications en mémoire, pour les tests et un processus qui ne garde rien. |

## Événements

| Type | Rôle |
|---|---|
| `Event\CraftStarted` | Une fabrication a démarré ; son détenteur, sa recette et sa clé. |
| `Event\CraftFinished` | Une fabrication est terminée et a donné ses objets. |
| `Event\CraftInterrupted` | Une fabrication en cours a été interrompue. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\LarpCraftingExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidLarpCrafting` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\LarpCraftRefused` | Un geste que le jeu ne permet pas maintenant. |
| `Exception\JobConflict` | Une autre requête a enregistré la fabrication la première. |
