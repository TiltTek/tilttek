# Reference

Every public type of the package, with its role.

## Writing recipes

| Type | Role |
|---|---|
| `LarpRecipeBook` | The `RecipeBook` of `tilttek/crafting` and the rules of its recipes, read from and written to plain values. |
| `LarpRecipe` | The rules of one recipe: skills, workshop, minutes per repetition, window. |
| `SkillRequirement` | A skill a recipe asks for, at a level of 1 to 20. |
| `CraftingWindow` | `Field`, `Downtime` or `Both`. |

## Crafting

| Type | Role |
|---|---|
| `LarpCrafter` | Previews, lists the startable recipes, starts, collects and interrupts crafts under a key. |
| `LarpPlan` | The plan of `tilttek/crafting`, the rules, the eligibility and the minutes of a craft. |
| `Skills` | The skills of a character and their levels. |
| `CraftingContext` | On the field or between games, at a workshop or at none. |
| `Eligibility` | Whether a character may craft a recipe here, and the reasons why not. |
| `Job` | One craft under its key, immutable and versioned, with its stored form. |
| `JobState` | `Running`, `Finished` or `Interrupted`. |

## Item cards

| Type | Role |
|---|---|
| `ItemCards` | Prints the cards of a finished craft, one per item given. |
| `ItemCard` | A card: serial number, item, tags, craft, expiry, code. |
| `CardSigner` | Signs and checks the codes under the game's secret and up to four previous ones. |
| `CardCheck` | `Valid`, `Expired` or `Invalid`. |

## Storing

| Type | Role |
|---|---|
| `Contract\JobStoreInterface` | Where the crafts live, saved over their version. |
| `Store\InMemoryJobStore` | The crafts in memory, for tests and a process that keeps nothing. |

## Events

| Type | Role |
|---|---|
| `Event\CraftStarted` | A craft started; its holder, recipe and key. |
| `Event\CraftFinished` | A craft finished and gave its items. |
| `Event\CraftInterrupted` | A craft under way was interrupted. |

## Exceptions

| Type | Role |
|---|---|
| `Exception\LarpCraftingExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLarpCrafting` | A value out of its shape or its bounds. |
| `Exception\LarpCraftRefused` | A move the game does not allow now. |
| `Exception\JobConflict` | Another request saved the craft first. |
