<!-- phil-dev source-sha256=135caeb2a3ca9f11f8af3eb60daefded21b4dbc4330937908a8241036078b758 -->
# Projets et étapes

## Un projet

`Project::start()` ouvre le journal d'un costume : son identifiant, son auteur, le personnage et l'œuvre d'où il
vient. Il commence privé, sans budget, sans convention et sans étapes.

```php
$project = Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')
    ->withReference('https://example.com/aloy-reference.png')
    ->aimingAt(new Target('otakuthon-2027', 'Otakuthon 2027', $deadline));
```

Chaque changement donne un nouveau projet et laisse le précédent tel qu'il était. Les identifiants font 1 à 64
lettres ASCII, chiffres, `.`, `_` ou `-`, à partir d'une lettre ou d'un chiffre ; le personnage et l'œuvre tiennent
sur une ligne de 200 caractères au plus ; la référence, une adresse ou un envoi, sur une ligne de 500.

## Étapes

Une étape est prévue quand elle est ajoutée, dans l'ordre où l'auteur les liste, 200 au plus.

```php
$project = $project
    ->addStep(Step::of('bow', 'The bow'))
    ->addStep(Step::of('wig', 'The wig'))
    ->startStep('bow', $now)                 // planned → in progress
    ->completeStep('bow', $later)            // → done
    ->completeStep('wig', $later)            // a planned step done starts at the same instant
    ->reopenStep('wig')                      // done → in progress, to take it up again
    ->withStepNotes('wig', "Heat-styled.\nNeeds more spray.");
```

| Depuis | `startStep()` | `completeStep()` | `reopenStep()` |
|---|---|---|---|
| Prévue | En cours | Faite | Refusé |
| En cours | Refusé | Faite | Refusé |
| Faite | Refusé | Refusé | En cours |

Une étape n'est pas faite avant d'avoir commencé. Les instants sont gardés en UTC. Les notes tiennent sur autant de
lignes qu'il leur faut, 4 000 caractères au plus.

## Photos

`addPhoto()` ajoute une photo datée à une étape, 50 par étape : l'envoi que l'application garde, l'instant de la
prise, et une légende ou aucune.

```php
$project = $project->addPhoto('bow', new Photo('upload-12', $takenAt, 'Foam core sealed'));

$project->timeline();      // [['step' => 'bow', 'photo' => Photo], …] in the order the photos were taken
$project->buildPhotos();   // the photos of the steps done, in the order they were taken
```

Les photos prises au même instant restent dans l'ordre de leurs étapes. `buildPhotos()` donne ce qu'un concours de
costumes demande pour juger la confection d'une inscription.

## Qui voit un projet

| `Visibility` | Qui voit le projet |
|---|---|
| `Private`, par défaut | Son auteur. |
| `Friends` | Son auteur, et les membres que l'application dit amis de l'auteur. |
| `Public` | Tout le monde, visiteur non connecté compris. |

```php
$project->isVisibleTo($viewerId, friend: $friends->are($owner, $viewerId));
$project->isVisibleTo(null);    // a visitor not signed in
```

La bibliothèque ne publie rien et ne le demande jamais : aucune série, aucun rappel de publier.

## L'avancement et la convention

```php
$project->progress()->percent();   // the share of the steps done, rounded down
$project->progress()->isComplete();
$project->daysLeft($now);          // whole days before the deadline, negative once it has passed; null without one
$project->isLate($now);            // due or passed, and not finished
```

## Finir

`finish()` ferme un projet dont toutes les étapes sont faites. Un projet fini ne change plus, sauf qui le voit, sa
référence et l'inscription de tilttek/cosplay-contest sous laquelle il est inscrit.

```php
$project = $project->finish($now)->withContestEntry('e-17')->withVisibility(Visibility::Public);
```

L'inscription au concours peut aussi être donnée avant que le projet soit fini : les concours ouvrent leurs
inscriptions des mois d'avance.
