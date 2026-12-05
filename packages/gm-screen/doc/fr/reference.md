<!-- phil-dev source-sha256=9af6880f21d2cefc71333016e309655b2768f96bca36b8ab6afc4af501d70ede -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Écrans

| Type | Rôle |
|---|---|
| `GmScreens` | Le service : créer, changer, ajouter, changer, placer et retirer un panneau, céder, supprimer, lire et montrer. |
| `Screen` | Un écran de maître de jeu pour une campagne : son titre et ses panneaux, dans l'ordre donné et dans l'ordre montré. |
| `Panel` | Un panneau d'un écran, trouvé par sa clé : des règles, une note, des tables ou des états, et son placement. |
| `PanelKind` | Des règles, des tables, des états ou une note. |
| `Placement` | Avant ou après un autre panneau, par sa clé. |
| `Side` | Avant ou après. |

## Vues

| Type | Rôle |
|---|---|
| `View\ScreenView` | Un écran tel que son maître de jeu le voit : ses panneaux dans l'ordre montré. |
| `View\PanelView` | Un panneau tel que montré, avec les entrées que son index n'a plus. |

## Ports, adaptateurs et magasins

| Type | Rôle |
|---|---|
| `Contract\ScreenStore` | Conserve les écrans à une version, les supprime et lit ceux d'une campagne. |
| `Contract\ScreenObserver` | Avertit des événements d'un écran. |
| `Contract\TableIndex` | Dit si une table de référence a la clé. |
| `Contract\ConditionIndex` | Dit si un état a l'identifiant. |
| `Adapter\ReferenceTablesIndex` | Les tables d'un `TableCatalogue` de `tilttek/reference-tables`. |
| `Adapter\ConditionsIndex` | Les états d'un `ConditionCatalogue` de `tilttek/conditions`. |
| `Store\InMemoryScreenStore` | Les écrans en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\ScreenEvent` | Chaque événement : l'écran. |
| `Event\ScreenCreated` | Un écran a été créé pour une campagne. |
| `Event\ScreenChanged` | Son titre ou ses panneaux ont été changés d'un bloc. |
| `Event\PanelAdded` | Un panneau a été ajouté. |
| `Event\PanelChanged` | Un panneau a été changé sur place. |
| `Event\PanelMoved` | Un panneau a été placé ailleurs. |
| `Event\PanelRemoved` | Un panneau a été retiré. |
| `Event\ScreenHandedOver` | Il a été cédé à un autre maître de jeu. |
| `Event\ScreenDeleted` | Il a été supprimé. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\GmScreenException` | Chaque exception de la bibliothèque. |
| `Exception\InvalidScreen` | Une valeur hors de sa forme ou de ses bornes, un placement impossible à conserver, ou un panneau que l'écran n'a pas. |
| `Exception\UnknownReference` | Un panneau nomme une table ou un état que son index n'a pas. |
| `Exception\ScreenRefused` | Un changement que le service n'autorise pas. |
| `Exception\ScreenNotFound` | Aucun écran n'a cet identifiant. |
| `Exception\ScreenConflict` | L'écran a changé depuis qu'il a été lu. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme d'un identifiant, d'une clé et d'une référence, et les listes de références distinctes. |
| `Internal\Text` | Une ligne ou des lignes de texte, vérifiées et bornées. |
| `Internal\Ordering` | L'ordre des panneaux d'après leurs placements. |
