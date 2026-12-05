<!-- phil-dev source-sha256=a5c3b64e696e88ce2a0850963ff641147fb49a28be7fe85a6379614cdae467af -->
# Écrire les recettes

Une recette de `tilttek/crafting` dit ce qu'une fabrication prend et donne. Les règles du jeu disent qui peut la
fabriquer, où, quand et pendant combien de temps. Les deux s'écrivent dans la même configuration.

```yaml
recipes:
  iron-sword:
    ingredients:
      - { tag: metal, quantity: 2 }          # any item tagged "metal"
      - { item: anvil, consumed: false }     # a tool, held and never taken
    outputs: [{ item: iron-sword }]
    returns: [{ item: slag }]
    skills: { smithing: 3 }
    workshop: forge
    minutes: 30
  healing-potion:                            # no rules: anyone, anywhere on the field, at once
    ingredients: [{ item: red-herb, quantity: 2 }]
    outputs: [{ item: healing-potion }]
  scroll:
    ingredients: [{ item: parchment }]
    outputs: [{ item: scroll }]
    window: downtime
    minutes: 60
```

`LarpRecipeBook::fromArray()` retire de chaque recette les clés `skills`, `workshop`, `minutes` et `window`, les lit
comme une `LarpRecipe`, et donne le reste à `RecipeBook::fromArray()`, avec une politique de consommation au besoin. Un
refus de `tilttek/crafting` revient en `InvalidLarpCrafting`, sa cause gardée. `toArray()` réécrit le livre et les
règles, chaque valeur écrite en entier ; les règles d'une recette qui n'en a pas sont omises.

## Les règles

| Clé | Valeur | Quand elle est omise |
|---|---|---|
| `skills` | Une table des compétences et de leurs niveaux, jusqu'à 8, chaque niveau de 1 à 20. | Aucune compétence demandée. |
| `workshop` | Le code d'un atelier : `forge`, `laboratory`. | Fabriquée n'importe où. |
| `minutes` | 0 à 1 440 minutes de jeu par répétition. | 0 : fabriquée d'un coup. |
| `window` | `field`, `downtime` ou `both`. | `field`. |

L'artisanat reste sur le terrain par défaut : un jeu où tout se fabrique en ligne entre deux événements vide le
terrain ; `downtime` et `both` sont donc un choix que chaque GN fait recette par recette.

Les codes — compétences, ateliers, recettes, objets, étiquettes — font 1 à 96 lettres minuscules, chiffres, `_`, `-` ou
points simples, et commencent par une lettre, comme dans `tilttek/crafting`.

## Qui peut fabriquer

L'application lit les compétences du personnage sur sa fiche et les passe en `Skills::of(['smithing' => 3])`, jusqu'à
200 compétences. Elle dit où se tient le personnage avec `CraftingContext::onField('forge')` ou
`CraftingContext::downtime()`. `Eligibility::of($rules, $skills, $context)` énumère chaque raison du refus, en phrases
à montrer au joueur :

```text
The recipe "iron-sword" is crafted at the workshop "forge".
The recipe "iron-sword" asks for the skill "smithing" at level 3; the character has level 2.
```

## Évolutions

Une recette d'évolution de `tilttek/crafting` change un objet en sa forme suivante. Minutée, elle prend l'objet au
départ et nomme l'évolution dans la fabrication de l'inventaire qui donne le nouvel objet, pour que l'application
puisse reporter l'histoire de l'objet.
