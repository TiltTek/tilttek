<!-- phil-dev source-sha256=0234a5e92f8814ce1083c7e21b0e3fc823be6d50d65301a7e59973800c144cee -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-crafting` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `LarpRecipe` et `SkillRequirement` : les règles du jeu pour une recette, jusqu'à 8 compétences à un niveau de 1 à 20,
  un atelier, 0 à 1 440 minutes de jeu par répétition et une `CraftingWindow` — sur le terrain par défaut, entre deux
  GN, ou les deux.
- `LarpRecipeBook` : le `RecipeBook` de `tilttek/crafting` et ses règles lus d'une seule configuration, les clés
  `skills`, `workshop`, `minutes` et `window` retirées de chaque recette avant `RecipeBook::fromArray()`, les refus de
  `tilttek/crafting` enveloppés, réécrit par `toArray()` ; aucune règle pour une recette laissée sans règle.
- `Skills`, `CraftingContext` et `Eligibility` : les compétences du personnage lues par l'application, sur le terrain
  ou entre deux GN, à un atelier ou à aucun, et chaque raison du refus en une phrase.
- `LarpCrafter` : un aperçu (`LarpPlan`), les recettes démarrables maintenant, un démarrage sous une clé — une recette
  sans durée fabriquée d'un coup par `Crafter::craft()`, une recette minutée qui prend ses ingrédients dans une
  fabrication de l'inventaire sous `<clé>/start` et donne ses objets une fois récupérés sous `<clé>/finish` —,
  `collect()`, `interrupt()` (ingrédients perdus), au plus 20 fabrications en cours par personnage, une fabrication
  reprise après une coupure sans rien déplacer deux fois, des conflits de version réglés ; une évolution minutée nommée
  à la remise de son objet.
- `Job` et `JobState` : une fabrication par clé, immuable et versionnée, avec sa forme stockée vérifiée à la lecture
  (dates RFC 3339 relues au même texte).
- `Contract\JobStoreInterface` et `Store\InMemoryJobStore`, qui enregistre par-dessus la version.
- `ItemCards`, `ItemCard`, `CardSigner` et `CardCheck` : une carte par objet donné, un numéro de série tiré de la clé
  et de l'objet, un code de 60 bits de HMAC-SHA-256 sous une clé dérivée par HKDF du secret du jeu, en base 32 de
  Crockford (I, L, O lus 1, 1, 0), une expiration, quatre anciens secrets acceptés, comparé en temps constant.
- `Event\CraftStarted`, `Event\CraftFinished` et `Event\CraftInterrupted`, qui ne nomment que des identifiants.
- `Exception\LarpCraftingExceptionInterface`, `InvalidLarpCrafting`, `LarpCraftRefused` et `JobConflict`.
- La cible de fuzzing `larp-recipe-book` et le banc d'essai d'un livre de 1 000 recettes, d'une fabrication minutée,
  des recettes démarrables, d'une fabrication stockée relue et d'une carte signée puis vérifiée.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
