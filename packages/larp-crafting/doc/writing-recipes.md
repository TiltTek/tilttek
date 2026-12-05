# Writing recipes

A recipe of `tilttek/crafting` says what a craft takes and gives. The rules of the game say who may craft it, where,
when and for how long. Both are written in the same configuration.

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

`LarpRecipeBook::fromArray()` takes the keys `skills`, `workshop`, `minutes` and `window` out of each recipe, reads
them as a `LarpRecipe`, and gives the rest to `RecipeBook::fromArray()`, with an optional consumption policy. A refusal
of `tilttek/crafting` comes back as `InvalidLarpCrafting`, its cause kept. `toArray()` writes the book and the rules
back, every value spelled out; the rules of a recipe without any are left out.

## The rules

| Key | Value | When left out |
|---|---|---|
| `skills` | A map of skills to levels, up to 8, each level 1 to 20. | No skill asked. |
| `workshop` | The code of a workshop: `forge`, `laboratory`. | Crafted anywhere. |
| `minutes` | 0 to 1 440 minutes of game time per repetition. | 0: crafted at once. |
| `window` | `field`, `downtime` or `both`. | `field`. |

Crafting stays on the field by default: a game where everything is crafted online between two events empties the
field, so `downtime` and `both` are a choice each game makes recipe by recipe.

Codes — skills, workshops, recipes, items, tags — are 1 to 96 lowercase letters, digits, `_`, `-` or single dots,
starting with a letter, as in `tilttek/crafting`.

## Who may craft

The application reads the character's skills from the sheet and passes them as `Skills::of(['smithing' => 3])`, up to
200 skills. It tells where the character stands with `CraftingContext::onField('forge')` or
`CraftingContext::downtime()`. `Eligibility::of($rules, $skills, $context)` lists every reason to refuse, in
sentences to show the player:

```text
The recipe "iron-sword" is crafted at the workshop "forge".
The recipe "iron-sword" asks for the skill "smithing" at level 3; the character has level 2.
```

## Evolutions

An evolving recipe of `tilttek/crafting` turns one item into its next form. Timed, it takes the item at the start and
names the evolution in the craft of the inventory that gives the new item, so the application can carry the history
of the item over.
