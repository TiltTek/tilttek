<!-- phil-dev source-sha256=ff15c1c8144574dc95b53caa15d605d3e07363e364b0fc5f57c93eada590ff85 -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Règles

| Type | Rôle |
|---|---|
| `CreationRules` | Les règles d'un système : leur clé, la clé du système, les statistiques et les champs dans l'ordre. |
| `Stats` | Les attributs que les règles remplissent, la méthode, et le lancer avec son total minimum, les valeurs fixes ou les points. |
| `StatMethod` | Chacun dans l'ordre, tableau lancé, tableau fixe, ou acheté avec des points. |
| `PointBuy` | Un budget et le coût de chaque valeur : ce que des valeurs coûtent, et les points qui restent. |
| `Field` | Un champ tiré d'un générateur, nommé avec des marqueurs, ou lancé avec des dés ; une valeur ou jusqu'à 16. |
| `FieldKind` | Tiré ou lancé. |
| `RulesCatalogue` | Les règles d'une application, par clé et par système. |

## Tirage

| Type | Rôle |
|---|---|
| `CharacterRoller` | Le service : vérifie les règles contre les systèmes et les générateurs, et tire des personnages à partir d'une graine donnée ou tirée. |
| `RandomCharacter` | Un personnage : règles, système, graine, statistiques, champs, attributions et valeurs modifiées à la main. |
| `Contract\CharacterObserver` | Informé de chaque personnage tiré. |
| `Event\CharacterRolled` | Un tirage, par les clés des règles et du système, et si la graine a été donnée. |

## Fiches de personnage

L'intégration facultative avec `tilttek/character-sheet`, que le paquet ne fait que suggérer.

| Type | Rôle |
|---|---|
| `CharacterSheet\SheetFiller` | Crée une fiche remplie avec un personnage tiré : ses valeurs d'attributs et son nom. |

## Format

| Type | Rôle |
|---|---|
| `Format\RulesReader` | Lit un document YAML ou JSON du format `tilttek-random-character/1` en un catalogue. |
| `Format\Syntax` | YAML ou JSON, et la syntaxe d'un fichier selon son extension. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\RandomCharacterException` | L'interface que chaque exception de la bibliothèque implémente. |
| `Exception\InvalidRules` | Des règles qui ne peuvent être ni construites ni tirées. |
| `Exception\InvalidDocument` | Un document qui ne peut pas être lu, à son emplacement. |
| `Exception\InvalidSeed` | Une graine qui ne peut pas rejouer un personnage. |
| `Exception\InvalidEdit` | Un changement qu'un personnage ne peut pas accepter. |
| `Exception\UnknownRules` | Aucun jeu de règles de cette clé. |
| `Exception\RollFailed` | Un tirage qui n'a pas pu donner de personnage. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Check` | Les vérifications des clés, des clés de champs et des notations de dés. |
| `Internal\Fields` | Un dictionnaire d'un document, lu champ par champ. |
