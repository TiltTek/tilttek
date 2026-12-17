<!-- phil-dev source-sha256=af4aa86b6e9fdf0f306064e69f3ae4a9edd75ac3dbb59d5715939d81b58d5b9c -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-crafting` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha : l'inventaire garde une fabrication sans durée sous `<clé>/craft`, et non plus
sous la clé elle-même.

### Sécurité

- Une clé pouvait nommer l'étape d'une autre fabrication : une fabrication sans durée sous `k1/finish` prenait la place
  de la fin de la fabrication minutée `k1`, qui était alors marquée terminée sans que ses objets soient jamais donnés,
  le refus de l'inventaire passant inaperçu. Chaque fabrication de l'inventaire se termine maintenant par le suffixe de
  son étape — `<clé>/craft`, `<clé>/start`, `<clé>/finish` — ; une étape que l'inventaire a déjà enregistrée n'est
  reprise que si c'est l'étape demandée, un démarrage qui a donné des objets ou une fin qui donne d'autres objets étant
  refusé par `LarpCraftRefused` ; et `CraftFinished` d'une fabrication minutée est envoyé par la requête qui a donné
  ses objets, une fois qu'ils le sont (audit T-61).

### Modifié

- Une fabrication sans durée est appliquée à l'inventaire sous `<clé>/craft` ; son événement `Crafted` de
  `tilttek/crafting` porte cette clé. Un inventaire qui gardait ces fabrications sous la clé seule les fabrique de
  nouveau si elles sont redemandées après une coupure.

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
