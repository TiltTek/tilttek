<!-- phil-dev source-sha256=61113c113a4acdd61f765c0b4d468d02be976a86d6753f059403f21f6ecdeb96 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Ranger les recettes et les étagères | Implémentez `Contract\RecipeStoreInterface` ; le service vérifie chaque règle avant d'écrire, `saveRecipe()` refuse une recette qui ne suit pas la révision gardée, `removeRecipe()` laisse aux adaptations leur origine, `anonymizeOrigins()` ôte la recette et l'auteur des origines qui nomment cet auteur et ajoute un à chaque révision, en une seule écriture, et `savePaint()` remplace la peinture de même clé, sans toucher à sa marque « presque vide ». Une étape tient une `Paint` ou un `Mix`, et chacune de ses variantes aussi : gardez lequel des deux c'est. Une `Paint::$key` prend jusqu'à 902 octets, une `SamePot::$key` jusqu'à 1 805, et les deux se comparent octet par octet : une colonne de base de données demande une collation binaire, ou une empreinte de la clé. |
| Ranger les photos | Gardez l'image dans le stockage de l'application, et passez sa clé ou son adresse comme `Photo::$location`. |
| Lier une recette à des figurines | Nommez son identifiant dans `Miniature::$recipes` de tilttek/minis-tracker. |
| Proposer des peintures où choisir | Gardez une liste que donnent les membres ou une licence, et construisez chaque `Paint` à partir d'elle ; la bibliothèque n'en fournit aucune. |
