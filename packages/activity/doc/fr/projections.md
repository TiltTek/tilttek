<!-- phil-dev source-sha256=1f39c84809b508c92c8f2683a6889c287d79cff9c8b61d7c50898f67ecfc183c -->
# Projections

Une projection est un lecteur du journal qui tient son propre état — les points d'un membre, la progression d'un badge,
les parties jouées cette saison — pour que le journal ne soit lu en entier que lorsqu'une règle change.

## En écrire une

```php
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Projection\Projection;

final class GamesPlayed implements Projection
{
    public function name(): string { return 'games_played'; }

    public function filter(): Filter { return Filter::all()->verbs('game.played'); }

    public function apply(Entry $entry): void
    {
        $this->store->add($entry->activity->member, $entry->isCancellation() ? -1 : 1, $entry->position);
    }

    public function reset(?DateTimeImmutable $since): void
    {
        $this->store->forgetFrom($since); // everything when $since is null
    }
}
```

- **`name()`** est le nom sous lequel son point de reprise est gardé : de 1 à 64 lettres minuscules, chiffres, `_`,
  `.` ou `-`, en commençant par une lettre. Deux projections ne peuvent pas partager un nom.
- **`filter()`** indique quelles activités elle lit ; les autres ne lui sont pas remises.
- **`apply()`** reçoit une activité enregistrée, ou l'annulation d'une activité, à défaire. Un plantage entre
  l'application et l'enregistrement du point de reprise remet les mêmes entrées : gardez les positions appliquées, ou
  faites en sorte que `apply()` tolère une répétition.
- **`reset()`** oublie ce qui a été dérivé des activités à partir de `since`, avant qu'elles soient remises de nouveau.

## Le projecteur

```php
use Tilttek\Activity\Projection\Projector;

$projector = new Projector($log, $checkpoints, batchSize: 500);
$projector->catchUp($gamesPlayed);              // the entries it has not seen
$projector->rebuild($gamesPlayed, $seasonStart); // a rule changed: replay the season
$projector->lag($gamesPlayed);                   // how many positions the journal goes past its checkpoint
```

- **Rattraper** remet à la projection les entrées situées après son point de reprise, par lots. Le point de reprise
  avance après chaque lot : un échec perd au plus un lot, que l'exécution suivante remet. Les entrées que le filtre
  exclut font aussi avancer le point de reprise, jusqu'à la fin du journal tel qu'il était au début de l'exécution.
- **Membres hors jeu** : un projecteur qui reçoit `outOfPlay` ne remet aucune de leurs entrées à une projection, quand il
  rattrape ou reconstruit ; le point de reprise avance au-delà ([Enregistrer l'activité](recording.md#membres-hors-jeu)).
- **Reconstruire** remet la projection à zéro à partir de `since` — en entier sans lui — et lui remet de nouveau les
  activités de cette période, depuis le début du journal. Quand le filtre de la projection commence plus tard, le début
  le plus tardif l'emporte. Les entrées que la projection n'avait pas encore vues lui sont remises quelle que soit leur
  date. Une projection qui n'a rien vu lit tout le journal : pour commencer à une date, c'est son `filter()` qui le dit.
- **Une reconstruction arrêtée en route** (un plantage, un déploiement) est terminée par le rattrapage suivant, sur la
  même période : à partir du dernier lot, ou de la remise à zéro si celle-ci n'était pas finie. D'ici là, `lag()` compte
  ce qui reste. Une projection qui garde en mémoire ce que sa remise à zéro a oublié, pour ne rien annoncer deux fois,
  l'a alors perdu et peut annoncer de nouveau.
- **Le retard** compte des positions : il reste au plus ce nombre d'entrées à lire, y compris celles qui sont effacées ou
  que le filtre laisse de côté. Un retard de 0 ne dit pas que tout a été lu : un journal qui attend une position
  manquante, comme celui de `tilttek/activity-bundle`, ne compte pas pendant ce temps les entrées au-dessus.
- **La fin d'une reconstruction** : quand une projection implémente `ReplayedProjection`, sa méthode `replayed()` est
  appelée une fois toutes les activités de la reconstruction remises, avant celles écrites depuis son début. Une
  projection qui annonce ce qu'elle dérive attend ce moment, et n'annonce que ce qui a changé. Un rattrapage ordinaire
  ne l'appelle jamais.
- **Une exécution à la fois.** Deux exécutions de la même projection au même moment appliqueraient deux fois les mêmes
  entrées : donnez un `ProjectionLock` au projecteur, ou lancez les rattrapages depuis un seul *worker*. Un rattrapage
  qui trouve une autre exécution en cours n'applique rien et rend 0 : cette exécution reprend ce qui reste avant de
  finir. Une reconstruction attend son tour. Le verrou ne couvre pas une transaction que l'application garde ouverte
  autour du geste, validée après la libération du verrou : `apply()` tolère quand même une répétition.

`Checkpoints` garde la position de chaque projection sous son nom ; `InMemoryCheckpoints` est celui en mémoire. Le
projecteur y garde aussi la reconstruction en cours, sous deux noms à lui par projection reconstruite : `#since:` et
`#end:`, suivis de 32 chiffres hexadécimaux.

## Projections en direct

```php
$journal = new Journal($log, $clock, observers: [new LiveProjections($projector, new Projections([$gamesPlayed]))]);
```

`LiveProjections` rattrape, après chaque nouvelle entrée, chaque projection dont le filtre la lit. Si une projection
échoue, l'entrée reste enregistrée et le point de reprise de la projection reste avant elle : le rattrapage suivant la
remet, et la même requête répétée sous la même clé fait rattraper, par `resume()`, les projections dont le point de
reprise (`Projector::behind()`) est encore avant l'entrée. Une projection qui échoue ne retient pas les autres : chacune
est essayée, puis le premier échec sort. Une application qui a beaucoup de projections, ou des
projections lentes, les garde hors de la requête et les rattrape plutôt depuis une tâche planifiée.
