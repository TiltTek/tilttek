<!-- phil-dev source-sha256=17d486a2db8d2c74159432b17fcd7e8fd85408be57bc6138f6fbaaad3f9c1360 -->
# La ligne du temps

## Entrées

Une `Entry` est un événement, à une date du monde, ou une période entre deux bornes, dont au moins une est datée :

```php
$battle = Entry::event('battle', 'The battle of the ford', WorldDate::fromString('1420-03-15'));
$truce = Entry::period('truce', 'The truce of the passes', Bound::fromString('1420-03-15'), Bound::open());
$reign = Entry::period('reign', 'The reign of Aldric', Bound::fromString('1412'), Bound::unknown());
```

Un identifiant compte 1 à 64 lettres ASCII, chiffres, `.`, `_` ou `-`, et commence par une lettre ou un chiffre ; un
identifiant fait de chiffres se traite comme les autres. Un titre compte 1 à 200 caractères et n'est pas vide. Une
entrée est immuable : `withTitle()`, `withBounds()`, `withStart()`, `withEnd()`, `withAudience()`, `withRevealAt()` et
`withLinks()` en donnent une nouvelle.

## Liens

`withLinks(new Link('plot', 'passes'), new Link('character', '42'))` lie une entrée à 50 intrigues, personnages ou pages
au plus, chacun une fois ; les genres et les identifiants sont ceux de l'application. `Link::fromString('plot:passes')`
lit le texte qu'écrit `toString()`.

## La ligne du temps

```php
$timeline = Timeline::of($calendar, $battle, $truce, $reign);
$timeline = $timeline->with($reign->withEnd(Bound::fromString('1424')));   // in place
```

`Timeline::of()` construit d'un coup une ligne du temps de 10 000 entrées au plus, et vérifie chacune contre le
calendrier : une date que le calendrier n'a pas est refusée, comme une fin avant tous les jours du début. Une fin dans
un début flou est admise : une guerre de `142X` peut finir le `1420-01-01`. `with()` remplace en place l'entrée de même
identifiant, ou l'ajoute à la fin ; `without()`, `get()` et `has()` retirent, lisent et testent un identifiant.

| Méthode | Donne |
|---|---|
| `entries()` | Chaque entrée dans l'ordre du monde : par début, un début ouvert d'abord, un début inconnu à sa fin ; puis par fin ; puis dans l'ordre d'ajout. |
| `entriesAsAdded()` | Chaque entrée dans l'ordre d'ajout. |
| `span($id)` | Les jours du premier jour du début au dernier jour de la fin ; une borne ouverte ou inconnue prend les jours de l'autre. |
| `statusOn($id, $day)` | Où en est l'entrée un jour donné. |
| `between($from, $to)` | Les entrées qui peuvent couvrir un jour de la plage, dans l'ordre du monde ; une borne ouverte ou inconnue va aussi loin qu'elle le peut. |
| `involving($link)` | Les entrées liées à une intrigue, un personnage ou une page. |
| `seenBy($viewer, $at)` | Les entrées qu'un lecteur voit à ce moment. |

## Statuts

| Statut | Ce jour-là |
|---|---|
| `NotStarted` | Avant tous les jours du début. |
| `MaybeStarted` | Dans un début flou : approximatif, incertain, ou couvrant plus d'un jour. |
| `Ongoing` | Après le début, avant la fin ou sur une fin exacte, ou avec une fin ouverte. |
| `MaybeEnded` | Dans une fin floue. |
| `Ended` | Après tous les jours de la fin. |
| `StartUnknown` | Avant la fin d'une entrée dont le début est inconnu. |
| `EndUnknown` | Après le début d'une entrée dont la fin est inconnue. |
