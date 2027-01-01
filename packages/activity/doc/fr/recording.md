<!-- phil-dev source-sha256=d592e7ae4a3b6d5aca27bc05048b5ce81d75194fe3e5645ee205fa7950cb62a4 -->
# Enregistrer l'activité

## Une activité

Une `Activity` est un fait : *ce membre a fait ce geste, sur cet objet, à ce moment*.

| Partie | Type | Règle |
|---|---|---|
| `key` | `IdempotencyKey` | De 1 à 255 octets, sans espace blanc ni caractère de contrôle |
| `member` | `ResourceReference` | Le membre, tel que l'application le référence : `member:44` |
| `verb` | `Verb` | Des segments en minuscules faits de lettres, de chiffres et de `_`, commençant chacun par une lettre, joints par des points ; 128 octets au plus |
| `occurredAt` | `DateTimeImmutable` | Le moment du geste, qui n'est pas toujours celui de son enregistrement ; entre les années 1970 et 9999, en UTC |
| `object` | `?ResourceReference` | Ce sur quoi portait le geste — une partie, un commentaire, une commande, un autre membre — ou rien |
| `quantity` | `int` | La quantité du geste : une partie, trois pages, une commande de 42 ; de 1 à 1 000 000 000 |
| `context` | `Context` | Jusqu'à 16 entiers, booléens ou chaînes de 100 octets au plus, nommés, que les règles peuvent lire |

```php
use Tilttek\Activity\Activity;

$activity = Activity::of(
    key: 'order:2026-0193:paid',
    member: 'member:44',
    verb: 'order.paid',
    occurredAt: $paidAt,
    object: 'order:2026-0193',
    quantity: 42,
    context: ['channel' => 'web', 'first_order' => true],
);
```

`Activity::of()` prend des valeurs simples ; le constructeur prend les objets-valeurs.

**Une activité ne porte aucun texte du membre.** Un commentaire est l'objet de l'activité, par référence. Le contexte
contient des faits que fixe l'application — un système de jeu, un niveau, un indicateur —, jamais ce que le membre a
tapé. Le journal reste ainsi à l'écart d'une modération ou d'une modification, et son export reste court.

## La clé d'idempotence

**La même clé compte une seule fois.** Enregistrer une activité dont la clé est déjà dans le journal renvoie l'entrée
déjà présente, avec `Appended::$new` à faux, et n'avertit aucun observateur d'une nouvelle entrée : seuls ceux qui
gardent un point de reprise se la voient remettre, plus bas. Construisez la clé à partir de ce qui rend
le geste unique, jamais à partir du moment de son enregistrement :

| Geste | Une bonne clé |
|---|---|
| Un commentaire publié | `comment:4512` |
| Une commande payée | `order:2026-0193:paid` |
| Une partie jouée par l'un de ses joueurs | `game:812:player:44` |
| Une visite quotidienne | `visit:member:44:2026-11-07` |

La même clé pour un geste **différent** — un autre membre, verbe, objet, quantité ou contexte — lève
`IdempotencyConflict`. C'est un bogue dans la façon dont l'application construit ses clés, ou un geste renvoyé après
l'[effacement](erasure.md) de son objet, et l'enregistrer ferait perdre l'un des deux gestes. Le moment est exclu de
la comparaison, car une tâche relancée peut le dater de nouveau.

## Le moment

**Le journal enregistre un geste daté dans sa fenêtre** : au plus trente jours avant son horloge et cinq minutes après,
par défaut. En dehors, `Journal::record()` lève `InvalidActivity` et n'enregistre rien. Un moment donné par le client,
pour une action faite hors ligne, ne peut alors ni remonter loin pour récolter les plafonds des jours passés, ni se
placer si loin de maintenant qu'une série ou une période compte ses unités par milliards.

```php
use DateInterval;
use Tilttek\Activity\Journal;

$journal = new Journal($log, $clock, past: new DateInterval('P7D'), ahead: new DateInterval('PT1M'));
$importer = new Journal($log, $clock, past: null); // a history imported once, with no bound in the past
```

## Annuler

```php
$journal->cancel('order:2026-0193:paid'); // the order was refunded
```

Une annulation est une entrée distincte, à la position suivante, qui porte l'activité annulée : rien n'est réécrit dans
le journal, et un lecteur la rejoue comme l'inverse de l'activité. Annuler deux fois renvoie la première annulation.
Annuler une clé jamais enregistrée renvoie null. Une activité annulée ne peut pas être enregistrée de nouveau sous la
même clé : un nouveau geste prend une nouvelle clé.

## Verbes déclarés

```php
$journal = new Journal($log, $clock, Verbs::of(['news.commented', 'game.*', 'order.paid']));
```

Avec des verbes déclarés, une activité dont le verbe ne correspond à aucun motif lève `UnknownVerb` avant toute
écriture. Le plus souvent, c'est une faute de frappe qui enregistrerait un geste qu'aucune règle ne lit jamais. Sans
motifs, tous les verbes sont acceptés.

## Qui peut enregistrer un verbe, et combien

Chaque verbe suit une `VerbRule` : qui peut l'enregistrer, et les bornes de sa quantité. Un geste hors de celles-ci lève
`RefusedActivity` avant toute écriture, comme un verbe non déclaré.

```php
use Tilttek\Activity\{Source, VerbPattern, VerbRule, Verbs};

$journal = new Journal($log, $clock, new Verbs(
    VerbPattern::fromString('news.*'),
    new VerbRule(VerbPattern::fromString('game.scored'), Source::Client, min: 1, max: 100),
    new VerbRule(VerbPattern::fromString('level.reached'), Source::Client, measure: true, maxStep: 5),
));

$journal->record($activity);                 // the application's code saw the gesture
$journal->record($activity, Source::Client); // a browser game, through a token endpoint
```

| Réglage | Par défaut | Règle |
|---|---|---|
| `source` | `Source::Server` | `Server` : le code de l'application seulement. `Client` : aussi un client authentifié par un jeton |
| `min`, `max` | 1 et 1 000 000 000 | La quantité d'un geste, bornes comprises |
| `measure` | faux | La quantité est un relevé — le plus haut niveau atteint, les pages lues d'un livre — qui ne fait que monter |
| `maxStep` | aucun | Pour une mesure : de combien un relevé peut dépasser le plus haut du membre, ou zéro pour le premier |

`Verbs::of()` lit la même chose depuis des valeurs simples : `Verbs::of(['news.*'], ['game.scored' => ['source' =>
'client', 'max' => 100]])`, avec les clés `source`, `min`, `max`, `measure` et `max_step` ; `Verbs::toArray()` les
réécrit, pour un export.

- **Chaque verbe a une règle.** Un verbe qu'aucune règle ne nomme est enregistré par le serveur seulement, en toute
  quantité : un client n'enregistre que ce qu'une règle lui confie. La règle la plus précise s'applique : le verbe
  exact, puis le plus long préfixe, puis `*`.
- **Une règle déclare son motif.** Déclarer une seule règle rend tout autre verbe non déclaré, à moins que `*` ou son
  motif soit aussi déclaré.
- **Un relevé d'une mesure** sous le plus haut du membre est refusé, comme celui qui monte de plus de `maxStep`. Un
  relevé annulé ne compte plus. Le même geste enregistré de nouveau sous sa clé est retrouvé, pas vérifié de nouveau.
  Deux relevés enregistrés au même instant sont chacun vérifiés contre ceux déjà écrits : les bornes tiennent contre un
  client falsifié, pas entre deux requêtes de l'application qui se croisent.

La source, c'est à l'application de la dire : un client ne se dit jamais serveur. Enregistrez le geste d'un client par
un point d'accès qui authentifie le membre par un jeton court, jamais par la clé propre à l'application, et passez
`Source::Client`.

## Membres hors jeu

Le personnel, les comptes de test et les robots ne prennent part à aucun jeu. Un `Contract\OutOfPlay` dit qui ils sont ;
`OutOfPlayMembers` les nomme, avec les réponses propres à l'application :

```php
use Tilttek\Activity\OutOfPlayMembers;

$outOfPlay = OutOfPlayMembers::of(['member:1', 'member:2'], [$staffByRole]);
$journal = new Journal($log, $clock, outOfPlay: $outOfPlay);
$projector = new Projector($log, $checkpoints, outOfPlay: $outOfPlay);
```

Leurs gestes sont enregistrés — le journal reste le registre de ce qui s'est passé, et un paquet qui y garde ses
propres faits, comme kudos, les retrouve —, mais **aucun observateur n'en est averti** : aucune projection, aucune
récompense ni aucun webhook ne suit, et `Appended::$inPlay` est faux. Le `Projector` qui reçoit la même réponse ne les
remet à aucune projection quand il rattrape ou reconstruit. La réponse est lue à chaque enregistrement et à chaque
lecture : un membre mis hors jeu garde ce que les projections en ont tiré jusqu'à leur reconstruction, et un membre
remis en jeu y prend part dès lors. `Journal::totals()` lit le journal lui-même et les compte : une récompense lit une
projection.

## Observateurs

Un `JournalObserver` est averti de chaque **nouvelle** entrée, enregistrée ou annulée, juste après son écriture, dans
le même processus. Un doublon ne l'avertit pas, ni une entrée d'un membre hors jeu. Un observateur qui échoue laisse
passer son exception, une fois l'entrée écrite. `LiveProjections` est l'observateur qui tient les projections à jour
([Projections](projections.md)).

L'entrée est écrite avant que les observateurs soient avertis : un échec la laisse donc enregistrée, et la requête
répétée sous la même clé la trouve. Un observateur qui garde un point de reprise implémente `Contract\ResumableObserver`
: le journal lui remet l'entrée trouvée, enregistrée ou annulée de nouveau, par `resume()`, et l'observateur la reprend
si son point de reprise est avant la position de l'entrée (`LiveProjections` fait rattraper les projections qui sont
encore avant elle). Un point de reprise existe déjà pour chaque projection, si bien qu'aucune boîte d'envoi n'est
ajoutée : le journal est la boîte d'envoi, les points de reprise disent ce qui a été traité, et la requête répétée,
l'entrée suivante ou un rattrapage planifié compense un échec.
