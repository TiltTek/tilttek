<!-- phil-dev source-sha256=08c30b22c6f671e751e3e694372dabd650087f038b78e99d10c65e24c2ddab55 -->
# tilttek/cosplay-progress

**Le journal d'un costume en cours, étape par étape : photos datées, budget et dépenses, réserve de matériaux, la
convention pour laquelle il doit être prêt ; privé par défaut.**

tilttek/cosplay-progress est une bibliothèque PHP simple pour ceux qui fabriquent un costume. Un projet nomme le
personnage et l'œuvre d'où il vient, et la référence que suit son auteur ; ses étapes — patronner la cape, sceller la
mousse, coiffer la perruque — sont prévues, commencées et faites, chacune avec ses notes et ses photos datées. Le
projet compte l'argent qu'il dépense contre son budget, prend ses matériaux dans la réserve de son auteur, et compte
les jours qui restent avant la convention visée. Une fois toutes ses étapes faites, le projet est fini, et se lie à
l'inscription de tilttek/cosplay-contest sous laquelle il monte sur scène ; les photos de ses étapes sont ce qu'un
concours demande pour juger la confection.

- **Des étapes avec photos datées** : prévues, en cours, faites, reprises ; 200 étapes, 50 photos par étape.
- **Une chronologie** : chaque photo dans l'ordre où elle a été prise, et les photos des étapes faites pour un
  concours.
- **Un budget** : sa devise, le montant prévu ou aucun, les dépenses, ce qui reste, dépassé ou non.
- **Une réserve de matériaux** : partagée par les projets d'un même auteur, regarnie et entamée en unités entières.
- **Une convention où être prêt** : les jours qui restent, en retard une fois l'échéance venue sans costume fini.
- **Privé par défaut** : l'auteur toujours, ses amis ou tout le monde seulement quand il le dit ; aucune série, aucun
  rappel de publier.
- **Un projet fini reste tel quel** : seuls qui le voit, sa référence et son inscription au concours changent encore.
- **Des formes stockées vérifiées** : versionnées, chaque clé vérifiée, la place de chaque refus nommée ; passées au
  fuzz.
- **Sûr dans un worker** : des valeurs immuables, un codec sans état.

## État

| Partie | État |
|---|---|
| `Project`, `Step`, `StepStatus`, `Photo`, `Visibility`, `Progress` : le journal | Implémenté et testé |
| `Budget`, `Expense` : l'argent | Implémenté et testé |
| `Stash`, `Material`, `MaterialUse` : les matériaux | Implémenté et testé |
| `Target` : la convention | Implémenté et testé |
| `ProgressCodec` : les formes stockées | Implémenté et testé, passé au fuzz |
| Le bundle : magasin, pages d'un projet, envoi des photos, lien vers une inscription au concours | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis et installation. |
| [Projets et étapes](doc/fr/projects.md) | Un projet, ses étapes et ses photos, qui le voit, la chronologie, le finir. |
| [Budget et réserve](doc/fr/budget-and-stash.md) | Le budget et les dépenses, la réserve et les matériaux qu'une étape prend. |
| [Les formes stockées](doc/fr/storage.md) | Les valeurs simples où un projet et une réserve sont gardés. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzz et le banc. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/cosplay-progress
```

```php
use Tilttek\CosplayProgress\Budget;
use Tilttek\CosplayProgress\Expense;
use Tilttek\CosplayProgress\MaterialUse;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\Project;
use Tilttek\CosplayProgress\Step;
use Tilttek\CosplayProgress\Target;

$project = Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')
    ->withBudget(new Budget('CAD', 45_000))                    // 450.00 CAD
    ->aimingAt(new Target('otakuthon-2027', 'Otakuthon 2027', $deadline))
    ->addStep(Step::of('bow', 'The bow'))
    ->addStep(Step::of('armour', 'The armour'))
    ->startStep('bow', $now)
    ->addPhoto('bow', new Photo('upload-12', $now, 'Foam core'))
    ->spend(new Expense('x1', 'EVA foam', 3_999, $now, 'bow'));

[$project, $stash] = $project->useFrom($stash, new MaterialUse('eva-10mm', 'bow', 2));

$project->progress()->percent();   // 0: no step done yet
$project->remaining();             // 41001
$project->daysLeft($now);          // whole days before the convention
```

## Prérequis

PHP 8.5 ou une version plus récente avec `ext-mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
