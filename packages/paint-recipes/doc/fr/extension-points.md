<!-- phil-dev source-sha256=a1ff2e59103672b03243b5eb33aca80610630139d352ee4cd1a37937fb0b3992 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Ranger les recettes et les étagères | Implémentez `Contract\RecipeStoreInterface` ; le service vérifie chaque règle avant d'écrire, `saveRecipe()` refuse une recette qui ne suit pas la révision gardée, `removeRecipe()` laisse aux adaptations leur origine, `anonymizeOrigins()` ôte la recette et l'auteur des origines qui nomment cet auteur et ajoute un à chaque révision, en une seule écriture, et `savePaint()` remplace la peinture de même clé, sans toucher à sa marque « presque vide ». Une étape tient une `Paint` ou un `Mix`, et chacune de ses variantes aussi : gardez lequel des deux c'est. Reconstruisez chaque valeur par son constructeur, qui compose ses accents, et prenez-y la clé. Une `Paint::$key` prend jusqu'à 602 octets, une `SamePot::$key` jusqu'à 1 205, et les deux se comparent octet par octet : une colonne de base de données demande une collation binaire, ou une empreinte de la clé. |
| Ranger les photos | Gardez l'image dans le stockage de l'application, et passez sa clé ou son adresse comme `Photo::$location`. |
| Lier une recette à des figurines | Nommez son identifiant dans `Miniature::$recipes` de tilttek/minis-tracker. |
| Proposer des peintures où choisir | Gardez une liste que donnent les membres ou une licence, et construisez chaque `Paint` à partir d'elle ; la bibliothèque n'en fournit aucune. |
