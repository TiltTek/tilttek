<!-- phil-dev source-sha256=070342968f97baf4013a5486100507a84c1d2680b546197c618ecea784bcb5d5 -->
# Placer des autocollants

## Surfaces

Une surface est toute ressource que l'application nomme par un `ResourceReference` : `profile:1042`,
`message:0192f3c4`. Le `Contract\SurfacePolicy` que donne l'application dit si un détenteur peut y placer des
autocollants — son propre profil, ses propres messages ; il n'y a aucune valeur par défaut permissive.
`Policy\InMemorySurfacePolicy` assigne chaque surface à son détenteur.

## La transformation

Un `Transform` dit où un autocollant se trouve dans la couche d'autocollants de sa surface, et comment :

| Valeur | Unité | Bornes absolues |
|---|---|---|
| `x`, `y` | Millièmes de la largeur et de la hauteur de la couche, depuis le coin supérieur gauche, jusqu'au centre de l'autocollant | 0 à 1 000 |
| `scale` | Pourcentage de la taille naturelle de l'autocollant | 10 à 400 |
| `rotation` | Degrés entiers, dans le sens horaire | -180 à 180 |

Des positions relatives à la couche gardent un placement là où il a été mis, quelle que soit la largeur de l'écran.

## Les limites d'un site

`Limits` resserre la transformation et compte les placements :

| Limite | Valeur par défaut | Bornes absolues |
|---|---|---|
| `perSurface` | 12 | 1 à 100 |
| `perHolder` | 500 | 1 à 10 000 |
| `minScale`, `maxScale` | 50, 200 | 10 à 400, le plus petit d'abord |
| `maxRotation` | 45, dans un sens comme dans l'autre | 0 à 180 |

Les placements masqués comptent dans les limites jusqu'à ce qu'ils soient supprimés.

## Placer

`Stickers::place($holder, $request)` place un autocollant et répartit `Event\StickerPlaced` quand :

1. l'autocollant est dans le catalogue et n'est pas retiré ;
2. le détenteur le possède ;
3. la politique laisse le détenteur utiliser la surface ;
4. la transformation respecte les limites du site ;
5. la surface et le détenteur sont sous leurs limites.

Sinon elle lance `StickerRefused`, et rien n'est stocké. Le placement reçoit un identifiant de 32 caractères
hexadécimaux issu d'une source sûre, et son moment en UTC. Un modérateur, quand il y en a un, le révise avant qu'il soit
stocké — voir [Montrer et modérer](showing-and-moderating.md#modération).

## Déplacer et supprimer

`Stickers::move($holder, $placement, $transform)` déplace l'un des placements du détenteur dans les limites du site ;
`Stickers::remove($holder, $placement)` le supprime et répartit `Event\PlacementRemoved`. Le placement d'un autre
détenteur lance `StickerRefused` ; un placement inconnu lance `UnknownPlacement`.

## Requêtes d'un éditeur

`PlacementRequest::fromJson()` lit ce qu'envoie un éditeur d'autocollants, d'au plus 4 Kio et d'un seul niveau
d'imbrication, et `fromArray()` ce que donne un formulaire :

```json
{"sticker": "red-dragon", "surface": "profile:1042", "x": 800, "y": 120, "scale": 120, "rotation": -10}
```

`scale` vaut 100 par défaut et `rotation` 0. Une clé inconnue, une clé manquante, une valeur du mauvais type, une
surface qui n'est pas une référence de ressource ou une valeur hors des bornes absolues lance `InvalidSticker`, jamais
une autre exception ; les limites du site sont vérifiées quand la requête est placée.

## Concurrence

`Stickers::place()` compte d'abord les placements de la surface et du détenteur, pour refuser tôt, avant que le
modérateur ne révise quoi que ce soit. La limite est tenue par le stockage : `PlacementStore::add($placement, $limits)`
compte de nouveau et ajoute en une seule étape, et lance `StickerRefused` — `surfaceFull()` ou `holderFull()`, avec les
messages ci-dessus — quand un placement fait entre-temps a porté la surface ou le détenteur à sa limite. De deux
placements au même moment, l'un est ajouté et l'autre refusé.

La limite se trouve dans le stockage, et non derrière un verrou de la bibliothèque, parce que seul le stockage sait
comment ses écritures sont tenues à part :

- `Store\InMemoryPlacementStore` compte et ajoute en un seul appel, que rien dans son processus n'exécute à côté ;
- un stockage dans une base de données compte et ajoute dans une seule transaction qui tient la surface puis le
  détenteur — un verrou de ligne sur chacun, `SELECT … FOR UPDATE` sur une ligne par surface et par détenteur par
  exemple, toujours pris dans cet ordre pour que deux placements n'attendent jamais l'un après l'autre — et écrit le
  placement avant la fin de la transaction.

Un stockage qui compterait hors de cette transaction laisserait deux requêtes passer toutes deux une limite.
