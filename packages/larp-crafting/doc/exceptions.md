# Exceptions

Every exception of the library implements `Exception\LarpCraftingExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidLarpCrafting` | `InvalidArgumentException` | A recipe, its rules, a skill, a key, a selection, a stored craft, a tag or a secret is out of its shape or its bounds. |
| `LarpCraftRefused` | `DomainException` | An unknown recipe or craft, a character who may not craft here, items missing, too many crafts under way, a craft not ready, ended, or made under the key for another craft. |
| `JobConflict` | `RuntimeException` | Another request saved the craft first; `LarpCrafter` settles it, a store raises it. |

The refusals of `tilttek/crafting` come back wrapped — `InvalidRecipe` as `InvalidLarpCrafting`, `CraftRefused` as
`LarpCraftRefused` — with their cause kept as the previous exception.

## Messages

| Message | Cause |
|---|---|
| `The recipe "iron-sword" asks for at most 8 skills; it asks for 9.` | Too many skills. |
| `A repetition of the recipe "slow" takes 0 to 1440 minutes of game time; it takes 1441.` | Minutes out of bounds. |
| `The rules name the recipe "cake", which the book does not hold.` | Rules without a recipe. |
| `The recipe book holds no recipe "dragon".` | An unknown recipe. |
| `The recipe "iron-sword" is crafted at the workshop "forge".` | One of the reasons of `Eligibility`. |
| `The recipe "iron-sword" cannot be crafted: 2 × #metal missing.` | Items missing. |
| `A character has at most 20 crafts under way.` | Too many crafts under way. |
| `The key "k1" already made another craft.` | A key reused for another craft. |
| `The craft "k1" is ready at 2027-07-14T10:30:00+00:00.` | A collect too early. |
| `The craft "k1" was interrupted: it gives nothing.` | A collect after an interruption. |
| `The craft "k1" gives its cards once finished; it is running.` | Cards asked too early. |
| `A secret of the item cards is at least 32 bytes.` | A short secret. |
