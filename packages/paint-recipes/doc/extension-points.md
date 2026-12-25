# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the recipes and the shelves | Implement `Contract\RecipeStoreInterface`; the service checks every rule before it writes, `saveRecipe()` refuses a recipe that does not follow the revision kept, `removeRecipe()` leaves the adaptations their origin, `anonymizeOrigins()` takes the recipe and the author out of the origins that name the author and adds one to each revision, in a single write, and `savePaint()` replaces the paint with the same key, without touching its almost empty mark. A step holds a `Paint` or a `Mix`, and so does each of its alternatives: keep which one it is. Rebuild every value through its constructor, which composes its accents, and take the key from it. A `Paint::$key` takes up to 602 bytes, a `SamePot::$key` up to 1,205, and both are compared byte for byte: a database column needs a binary collation, or a hash of the key. |
| Store the photos | Keep the image in the application's storage, and pass its key or address as `Photo::$location`. |
| Link a recipe to miniatures | Name its identifier in `Miniature::$recipes` of tilttek/minis-tracker. |
| Offer paints to pick from | Keep a list the members or a licence give, and build each `Paint` from it; the library ships none. |
