<!-- phil-dev source-sha256=6a8478dc1a585f1aab58e17c37bc2c969f2998def6addfdd68454e7366b8fca5 -->
# Enregistrer la lecture

Une quête de lecture compte ce que mesure `phil/reading-progress` : le pourcentage le plus avancé qu'un lecteur a
atteint dans un document, et les deux événements d'une lecture, commencée et terminée. La bibliothèque transforme
chaque pas de lecture en activités de `tilttek/activity`, que toute quête, tout objectif ou tout badge lit ensuite de la
même façon.

## Livres

Un `Book` est un document tel que les quêtes le voient : l'identifiant de son `Document`, son nombre de pages imprimées
quand il en a un, et jusqu'à 15 **faits** — un genre, un système de jeu, un niveau, la région de l'auteur, la mention
d'un supplément de règles. Un fait se nomme comme une entrée de contexte d'activité (lettres minuscules, chiffres et
`_`, une lettre en premier) et contient un booléen, un entier ou une chaîne d'au plus 100 octets. Le nom `unit` est
réservé à la bibliothèque.

```php
use Tilttek\ReadingQuests\Book;

new Book('core-rulebook', 320, ['system' => 'dnd5e', 'author_region' => 'qc', 'supplement' => false]);
```

Les faits sont copiés dans le contexte de chaque activité du livre, si bien qu'une étape de quête choisit les livres par
eux. Ils décrivent le livre, jamais le lecteur.

Une `BookShelfInterface` trouve un livre par l'identifiant de son document. `InMemoryBookShelf` contient jusqu'à
100 000 livres, construits à partir de `Book` ou de valeurs simples avec `fromArray()`, qui refuse une clé qu'elle ne
connaît pas :

```yaml
core-rulebook: { pages: 320, facts: { system: dnd5e, supplement: false } }
monster-manual: { pages: 352, facts: { system: dnd5e, supplement: true } }
novella: { facts: { genre: fantasy } }    # no page count: measure it in minutes
```

## La mesure

Le site choisit une `ReadingMeasure` :

| Mesure | Ce qu'elle compte |
|---|---|
| `ReadingMeasure::pages()` | Les pages imprimées ; chaque livre compté a besoin d'un nombre de pages. |
| `ReadingMeasure::minutes($charactersPerMinute)` | La longueur du document divisée par une vitesse de lecture, de 1 à 100 000 caractères par minute, 1 000 par défaut, arrondie vers le haut. |

La quantité atteinte est la part du pourcentage le plus avancé, arrondie vers le bas : un livre de 200 pages lu à 37 %
a donné 74 pages. Une fois la lecture complète — à 100 %, ou au pourcentage d'achèvement plus bas que la page fixe —, le
livre entier compte, si bien que les pages après le dernier bloc lu ne se perdent pas.

Une lecture est comptée jusqu'à sa fin sur le total avec lequel elle a commencé, un `ReadingTotal` : son unité et la
quantité du livre entier. L'enregistreur le donne avec chaque mise à jour, et l'application le garde avec la progression
et le repasse. Le nombre de pages peut alors être corrigé, le document modifié ou la vitesse changée pendant que
quelqu'un lit : la lecture en cours garde son propre compte, et la lecture suivante du livre prend la mesure du jour.

**La quantité ne vient jamais du temps qu'une page reste à l'écran.** Un onglet laissé ouvert ne rapporte rien ; un
chapitre lu hors ligne rapporte tout une fois sa position arrivée. Revenir en arrière pour relire ne rapporte rien,
puisque le pourcentage le plus avancé ne recule jamais.

## Les activités

`ReadingActivities::between()` prend le livre, le document, le lecteur, la progression avant le pas et la mise à jour
que `Progress::record()` a donnée, et retourne les activités du pas, dans cet ordre :

| Verbe | Quand | Quantité | Contexte |
|---|---|---|---|
| `book.started` | La mise à jour contient `ReadingStarted` | 1 | Les faits du livre |
| `book.read` | La quantité atteinte a augmenté | Les pages ou les minutes gagnées | Les faits du livre et `unit`, `pages` ou `minutes` |
| `book.finished` | La mise à jour contient `ReadingCompleted` | 1 | Les faits du livre |

Chaque activité a le lecteur comme membre et `book:<identifier>` comme objet, et est datée à l'événement ou, pour une
quantité, au moment de la position. L'identifiant de lecteur donné à `Progress::record()` est une référence de
ressource, `member:44`.

### Clés

Chaque activité a une clé d'idempotence construite à partir d'une empreinte SHA-256 du lecteur, du livre et du numéro de
lecture, suivie de `:started`, `:finished` ou `:read:<unit>:<amount reached>:<total>`. Le même pas donné deux fois donne
les mêmes clés, et le journal le compte une fois : une requête répétée, une tâche relancée ou deux onglets qui envoient
la même position ne comptent rien en double.

### Relire un livre

Une lecture a un numéro, de 1 à 1 000. Quand l'application laisse un lecteur relire un livre à partir d'un
`Progress::none()` neuf, elle passe le numéro suivant : la nouvelle lecture compte de nouveau, commencée, pages et
terminée, sous des clés à elle.

## L'enregistreur

`ReadingRecorder` fait les deux en un seul appel : il trouve le livre sur l'étagère, enregistre la position sur la
progression, enregistre les activités dans le journal et retourne un `ReadingUpdate` avec la mise à jour de la
progression, les entrées du journal et la quantité nouvellement comptée.

```php
$result = $recorder->record($before, $document, 'member:44', $position, $at, completionPercent: 95, reading: 1, total: $total);

$row->progress = $result->update->progress->toString();   // store it after the journal recorded the activities
$row->unit = $result->total->unit->value;                 // the total this reading is counted on: the next call takes
$row->total = $result->total->amount;                     // new ReadingTotal($unit, $amount), null for a first position
foreach ($result->update->events as $event) {
    $dispatcher->dispatch($event);
}
$result->gained;                                          // pages or minutes counted for the first time
```

Le journal est écrit avant que quoi que ce soit soit stocké. Quand il refuse une activité — une position datée hors de
sa fenêtre, trente jours avant son horloge par défaut —, la progression n'est pas stockée, et le même appel refait ne
compte rien en double. L'application écrit le journal et la progression dans une même transaction : quand la
progression est refusée — une autre requête l'a gardée en premier —, les activités du pas sont défaites avec elle, et
aucun pas que la progression gardée n'a jamais fait ne reste crédité. `tilttek/reading-quests-bundle` le fait.

### Une progression à la fois

La quantité gagnée se lit depuis la progression d'avant le pas. Deux positions du même lecteur dans le même livre
enregistrées en même temps à partir de la même progression stockée compteraient chacune depuis elle : l'application
sérialise les écritures d'une progression — un verrou de ligne, ou un verrou par lecteur et par document —, comme elle
le fait déjà pour qu'une position n'écrase pas l'autre.
