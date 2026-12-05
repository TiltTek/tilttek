<!-- phil-dev source-sha256=d953a5825941824a30552644d2e434f21a5c8bff0adc15ab4defac3f301be48f -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\LarpCraftingExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidLarpCrafting` | `InvalidArgumentException` | Une recette, ses règles, une compétence, une clé, une sélection, une fabrication stockée, une étiquette ou un secret sort de sa forme ou de ses bornes. |
| `LarpCraftRefused` | `DomainException` | Une recette ou une fabrication inconnue, un personnage qui ne peut pas fabriquer ici, des objets manquants, trop de fabrications en cours, une fabrication pas prête, terminée, ou faite sous la clé d'une autre fabrication. |
| `JobConflict` | `RuntimeException` | Une autre requête a enregistré la fabrication la première ; `LarpCrafter` la règle, un magasin la lève. |

Les refus de `tilttek/crafting` reviennent enveloppés — `InvalidRecipe` en `InvalidLarpCrafting`, `CraftRefused` en
`LarpCraftRefused` — avec leur cause gardée comme exception précédente.

## Messages

| Message | Cause |
|---|---|
| `The recipe "iron-sword" asks for at most 8 skills; it asks for 9.` | Trop de compétences. |
| `A repetition of the recipe "slow" takes 0 to 1440 minutes of game time; it takes 1441.` | Des minutes hors bornes. |
| `The rules name the recipe "cake", which the book does not hold.` | Des règles sans recette. |
| `The recipe book holds no recipe "dragon".` | Une recette inconnue. |
| `The recipe "iron-sword" is crafted at the workshop "forge".` | Une des raisons d'`Eligibility`. |
| `The recipe "iron-sword" cannot be crafted: 2 × #metal missing.` | Des objets manquants. |
| `A character has at most 20 crafts under way.` | Trop de fabrications en cours. |
| `The key "k1" already made another craft.` | Une clé reprise pour une autre fabrication. |
| `The craft "k1" is ready at 2027-07-14T10:30:00+00:00.` | Une récupération trop tôt. |
| `The craft "k1" was interrupted: it gives nothing.` | Une récupération après une interruption. |
| `The craft "k1" gives its cards once finished; it is running.` | Des cartes demandées trop tôt. |
| `A secret of the item cards is at least 32 bytes.` | Un secret trop court. |
