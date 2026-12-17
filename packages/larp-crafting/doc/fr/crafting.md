<!-- phil-dev source-sha256=76baee364dbdc86130b2fc576d9be6ac52d72ef40d09a1137da26449208b532d -->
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

- **Une recette sans durée** est fabriquée d'un coup par `Crafter::craft()` sous `<clé>/craft` : les ingrédients sont pris,
  les objets donnés, et le `Job` revient terminé. `CraftStarted` puis `CraftFinished` sont envoyés.
- **Une recette minutée** vérifie les règles et les objets, puis prend les ingrédients dans une fabrication atomique
  de l'inventaire sous `<clé>/start` : les outils sont tenus, rien n'est encore donné. Le `Job` est en cours, prêt
  après les minutes de jeu de toutes les répétitions. `CraftStarted` est envoyé.

Un personnage a au plus 20 fabrications en cours. La sélection de `tilttek/crafting` choisit les objets d'un
ingrédient demandé par une étiquette.

## Récupérer et interrompre

`collect($key)` termine une fabrication dont le temps de jeu est écoulé et donne ses retours et ses produits dans une
fabrication de l'inventaire sous `<clé>/finish`, datée du moment où elle était prête ; `CraftFinished` est envoyé par la
requête qui les a donnés, une fois qu'ils le sont. Avant, elle est refusée avec l'heure à laquelle elle sera prête.
`interrupt($key)` met fin à une fabrication en cours : les ingrédients sont perdus, rien n'est donné, et
`CraftInterrupted` est envoyé. `job($key)` lit une fabrication ; `running($holder)` énumère celles en cours, la plus tôt
prête d'abord.

## Après une coupure

Chaque étape peut être redemandée avec la même clé. Une fabrication terminée ou interrompue revient telle quelle, ses
objets donnés une seule fois. Un démarrage coupé après la prise des ingrédients retrouve la fabrication de
l'inventaire sous `<clé>/start` et reprend à partir d'elle : rien n'est pris deux fois, et la fabrication garde
l'heure de son départ. La même clé demandée pour un autre détenteur, une autre recette ou un autre nombre de
répétitions est refusée.

Chaque fabrication de l'inventaire se termine par le suffixe de son étape — `/craft`, `/start` ou `/finish` —, si bien
qu'aucune clé, quel que soit son texte, ne nomme l'étape d'une autre fabrication : la clé `k1/finish` d'une fabrication
sans durée est gardée sous `k1/finish/craft` et laisse les objets de `k1` à donner. Une étape que l'inventaire a déjà
enregistrée n'est reprise que si c'est l'étape demandée : un démarrage qui a donné des objets, ou une fin qui donne
d'autres objets, est refusé par `LarpCraftRefused` plutôt que tenu pour fait.

Les requêtes simultanées sont départagées par les versions du magasin des fabrications : un démarrage qui perd la
course renvoie la fabrication gardée la première, une récupération en concurrence avec une autre donne les objets une
seule fois, et une récupération en concurrence avec une interruption ne donne rien.
