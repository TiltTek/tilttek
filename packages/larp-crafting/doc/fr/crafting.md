<!-- phil-dev source-sha256=59294b496c2f83e109180385c377d4654bd18fb4292e386c887edd0c22bb26be -->
# Fabriquer sur le terrain

## Avant de démarrer

`LarpCrafter::preview($holder, $recipe, $skills, $context, $times, $selection)` donne un `LarpPlan` : le plan de
`tilttek/crafting` — ce que prend chaque ingrédient, ce qui manque —, les règles, l'`Eligibility`, `minutes()` pour
toute la fabrication et `isStartable()`. `startable($holder, $skills, $context)` énumère les recettes que le
personnage peut démarrer une fois maintenant, ici, dans l'ordre du livre.

## Démarrer

```php
$job = $crafter->start($character, 'iron-sword', $key, $skills, CraftingContext::onField('forge'), times: 2);
```

La clé vient de la requête — un jeton de formulaire, un UUID fait par le client — et compte 1 à 184 caractères ASCII
visibles.

- **Une recette sans durée** est fabriquée d'un coup par `Crafter::craft()` sous la clé : les ingrédients sont pris,
  les objets donnés, et le `Job` revient terminé. `CraftStarted` puis `CraftFinished` sont envoyés.
- **Une recette minutée** vérifie les règles et les objets, puis prend les ingrédients dans une fabrication atomique
  de l'inventaire sous `<clé>/start` : les outils sont tenus, rien n'est encore donné. Le `Job` est en cours, prêt
  après les minutes de jeu de toutes les répétitions. `CraftStarted` est envoyé.

Un personnage a au plus 20 fabrications en cours. La sélection de `tilttek/crafting` choisit les objets d'un
ingrédient demandé par une étiquette.

## Récupérer et interrompre

`collect($key)` termine une fabrication dont le temps de jeu est écoulé et donne ses retours et ses produits dans une
fabrication de l'inventaire sous `<clé>/finish`, datée du moment où elle était prête ; `CraftFinished` est envoyé.
Avant, elle est refusée avec l'heure à laquelle elle sera prête. `interrupt($key)` met fin à une fabrication en cours :
les ingrédients sont perdus, rien n'est donné, et `CraftInterrupted` est envoyé. `job($key)` lit une fabrication ;
`running($holder)` énumère celles en cours, la plus tôt prête d'abord.

## Après une coupure

Chaque étape peut être redemandée avec la même clé. Une fabrication terminée ou interrompue revient telle quelle, ses
objets donnés une seule fois. Un démarrage coupé après la prise des ingrédients retrouve la fabrication de
l'inventaire sous `<clé>/start` et reprend à partir d'elle : rien n'est pris deux fois, et la fabrication garde
l'heure de son départ. La même clé demandée pour un autre détenteur, une autre recette ou un autre nombre de
répétitions est refusée.

Les requêtes simultanées sont départagées par les versions du magasin des fabrications : un démarrage qui perd la
course renvoie la fabrication gardée la première, une récupération en concurrence avec une autre donne les objets une
seule fois, et une récupération en concurrence avec une interruption ne donne rien.
