<!-- phil-dev source-sha256=141cab5c5ac93c24c44db2dc3170df636e173b048dff0741ba29d2ea6390e742 -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Feuilles

| Type | Rôle |
|---|---|
| `CharacterSheets` | Le service : créer, obtenir, calculer, renommer, fixer un attribut ou le niveau, ajouter, équiper et retirer des objets, dépenser et rétablir des charges, joindre et quitter des campagnes, fixer des champs de campagne, effacer. |
| `CharacterSheet` | Une feuille : son propriétaire, son système, son nom, ses attributs, son niveau, ses objets, ses charges dépensées, ses champs de campagne et sa version. |
| `Item` | Une pièce d'équipement : son nom, sa quantité, si elle est équipée, et ce qu'elle donne aux statistiques. |
| `Change` | Ce qui a changé sur une feuille : son nom, un attribut, son niveau, son équipement, ses charges ou un champ. |
| `SheetRules` | Les règles d'un système : ses valeurs dérivées dans l'ordre où elles sont calculées, ses réserves, son niveau le plus haut. |
| `Formula` | Une formule bornée en nombres entiers : lue, calculée et réécrite sous forme canonique. |
| `SheetCalculator` | Calcule une feuille par ses règles, avec des ajustements. |
| `View\ComputedSheet` | Une feuille calculée : niveau, attributs, équipement, valeurs dérivées et réserves, et chaque valeur par son nom. |
| `View\Pool` | Une réserve telle que calculée : son maximum, les charges dépensées et celles qui restent. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\SheetStore` | Garde les feuilles à une version. |
| `Contract\RuleBook` | Donne les règles de chaque système. |
| `Contract\SheetObserver` | Informé des événements d'une feuille. |
| `Rules\StaticRuleBook` | Les règles d'une liste fixe de systèmes. |
| `Store\InMemorySheetStore` | Les feuilles en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\SheetEvent` | Tout événement : l'identifiant de la feuille. |
| `Event\SheetCreated` | Une feuille a été créée, avec son propriétaire. |
| `Event\SheetChanged` | Quelque chose d'une feuille a changé, avec ce qui a changé. |
| `Event\CampaignJoined` | Une feuille a rejoint une campagne. |
| `Event\CampaignLeft` | Une feuille a quitté une campagne, dont les champs ont été effacés. |
| `Event\SheetDeleted` | Une feuille a été effacée. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\CharacterSheetException` | Toute exception de la bibliothèque. |
| `Exception\InvalidSheet` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\InvalidFormula` | Une formule qui ne peut pas être lue, vérifiée ou calculée. |
| `Exception\SheetRefused` | Un changement que la feuille telle qu'elle est n'autorise pas. |
| `Exception\SheetNotFound` | Aucune feuille de ce genre, ou aucune règle pour son système. |
| `Exception\SheetConflict` | La feuille a changé depuis sa lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\FormulaParser` | Lit le texte d'une formule en ses étapes. |
| `Internal\Identifier` | La forme d'un identifiant. |
| `Internal\Text` | La forme d'un nom, d'une clé et d'un texte de champ. |
