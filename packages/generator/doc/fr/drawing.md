<!-- phil-dev source-sha256=5babdd6ecc3cca11a5dd9ddb41b110aaf156fa403782bf98fec227359afd111f -->
# Tirages

`Generator::draw()` prend le nom d'un générateur et un `Draw`, et retourne un `DrawResult` :

```php
use Tilttek\Generator\Draw;

$result = $generator->draw('name.elf', new Draw(count: 5, unique: true, seed: 'table 7'));

$result->results;     // list of texts, structured results or maps
$result->first();     // the first result, or null
$result->isShort();   // fewer results than asked
$result->toArray();   // ['generator' => …, 'results' => […], 'requested' => 5, 'short' => false]
```

## Attributions

`DrawResult::$attributions` liste l'`Attribution` de chaque liste, entrée et générateur que les résultats ont utilisés
(une fois chacune, dans l'ordre où le tirage les a utilisés pour la première fois), pour que l'application affiche la
source, la licence et l'attribution de ce qu'elle imprime. L'attribution propre d'une entrée prend la place de celle de
sa liste ; un mot qu'invente une liste de Markov porte celle de sa liste. `toArray()` les ajoute sous `attributions`,
chacune avec les textes qu'elle a, quand il y en a :

```php
$result->toArray()['attributions'];   // [['source' => 'Old tables', 'licence' => 'CC-BY-4.0'], …]
```

Voyez [Listes et générateurs](lists-and-generators.md#dou-vient-le-texte).

## Un état d'un tirage au suivant

Un générateur muni d'un état (une table à mémoire) prend l'état que son dernier tirage a laissé, et retourne le
nouveau :

```php
$result = $generator->draw('weather', new Draw(count: 7, state: $saved));

$result->state;       // ['cell' => '13'], to keep for the next draw
$result->toArray();   // […, 'state' => ['cell' => '13']]
```

L'état d'un tirage est une table d'au plus `Draw::STATE_VALUES` (32) noms vers des textes d'au plus
`Draw::STATE_LENGTH` (1024) caractères, en UTF-8 comme le germe ; les nombres, les booléens et les objets qui
s'affichent se lisent comme des textes, tout le reste est une `InvalidDefinition`. La bibliothèque ne garde aucun état :
l'application le tient entre les tirages, par campagne, par table ou par personne, et le repasse. Un générateur sans
état ignore celui qu'apporte un tirage, et son résultat n'a pas d'état. Voyez [Tables à mémoire](memory.md).

## Résultats uniques

Un tirage unique (comme `generate('name', 3)` dans un gabarit et un champ `{generate: name, count: 3}`) produit des
résultats l'un après l'autre jusqu'à en avoir assez de différents, en les comparant en entier, ou jusqu'à avoir épuisé
ses tentatives : `Limits::$attempts` fois le nombre demandé. Il ne boucle jamais sans fin quand les listes n'en ont pas
assez : il retourne ce qu'il a trouvé, et `isShort()` le signale. Un tirage unique d'un générateur muni d'un état
écarte un résultat qu'il a déjà, avec l'état que ce résultat a laissé.

## Hasard et germes

Un tirage sans germe utilise le `Randomizer` du générateur : un moteur sûr par défaut, un moteur scénarisé ou doté d'un
germe dans les tests. Un tirage avec germe utilise `Xoshiro256StarStar` initialisé avec le SHA-256 du germe. Le même
germe, le même catalogue et la même version de PHP donnent les mêmes résultats, ce qui permet à un site de rejouer un
tirage ou de le partager par son germe. Un germe est un texte de 1 à `Draw::SEED_LENGTH` (256) caractères en UTF-8 ; tout
autre est refusé avec `InvalidDefinition`.

## Limites

`Limits` arrête un générateur emballé. Au-delà de l'une de ces limites, le tirage échoue avec `LimitExceeded` :

| Limite | Valeur par défaut | Ce qu'elle borne |
|---|---|---|
| `depth` | 8 | Les générateurs appelés les uns dans les autres, celui qui est tiré compris : un générateur qui s'appelle lui-même s'arrête. |
| `picks` | 1000 | Les tirages dans les listes, les lancers, `between`, les appels, les passages supplémentaires et les essais d'un mot inventé d'un résultat. |
| `milliseconds` | 250 | Le temps de processeur passé sur un résultat, vérifié à chaque tirage dans une liste, lancer, appel et pas, et avant le rendu de chaque gabarit. |
| `attempts` | 10 | Les tentatives par résultat demandé à un tirage unique. |
| `results` | 100 | Les résultats demandés à un tirage. |
| `cells` | 2500 | Les cases d'une carte ou les nœuds d'un graphe. |
| `drawMilliseconds` | 1000 | Le temps de processeur passé sur tout le tirage (chaque résultat, et chaque tentative d'un tirage unique), vérifié comme le temps d'un résultat. |
| `steps` | 10000 | Les tours de chaque boucle `for` et les affectations `{% set %}` d'un résultat ; et les valeurs et tableaux que contient un `where:` ou un `not:` d'un tirage. |
| `bytes` | 65536 | Le texte le plus long, en octets d'UTF-8, que `replace` ou `join` retourne, mesuré avant qu'il soit fait. |
| `megabytes` | 16 | La mémoire dont un résultat peut croître, vérifiée à chaque pas et à chaque tirage, et avant qu'un texte ou un tableau soit copié. |
| `drawMegabytes` | 64 | La mémoire dont le tirage entier peut croître, les résultats déjà faits compris, vérifiée avec celle d'un résultat. |
| `letters` | 100000 | Les lettres dont une liste de Markov apprend, la fin de chaque entrée comprise ; et celles de toutes les listes dont le générateur garde l'apprentissage. |

Celles-ci bornent ce qui est lu et compilé, avant tout tirage. Un chargement qui dépasse l'une d'elles est une
`InvalidDefinition`, un catalogue une `InvalidCatalog` :

| Limite | Défaut | Ce qu'elle borne |
|---|---|---|
| `files` | 1000 | Les fichiers que lit un appel de `FileLoader`. |
| `fileBytes` | 2097152 | Les octets d'un fichier, jamais lu au-delà. |
| `loadBytes` | 16777216 | Les octets de tous les fichiers d'un appel. |
| `values` | 1000000 | Les valeurs et tableaux que contiennent les documents d'un appel, alias YAML dépliés. |
| `templates` | 5000 | Les gabarits d'un catalogue : gabarits, variables, champs, cases et valeurs d'état. |
| `templateBytes` | 65536 | Les octets d'un gabarit, les filtres de son générateur compris. |
| `catalogBytes` | 1048576 | Les octets de tous les gabarits d'un catalogue. |

`Generator` prend les limites des tirages et des gabarits, `FileLoader` celles des fichiers : une application qui les
relève donne les mêmes `Limits` aux deux. Ce que le générateur garde d'un tirage à l'autre (les entrées d'une liste
filtrées par étiquette, ce qu'une liste de Markov a appris) ne compte dans la mémoire d'aucun résultat ni d'aucun
tirage.

Chaque gabarit est compilé à la construction du générateur : la limite de temps ne compte que le tirage, et non la
première compilation d'un gabarit. Sans répertoire de cache (l'argument `$cache` de `Generator`), Twig charge
chaque gabarit compilé par `eval()` ; avec un répertoire, il écrit chaque gabarit dans un fichier PHP de ce répertoire
et charge le fichier, que le cache d'opcodes garde ensuite. Une application de longue durée lui donne un répertoire.

Une application qui garde un grand catalogue dans un cache le vérifie une fois, quand elle écrit le cache, puis construit
son générateur avec `checked: true` sur un `Catalog::onDemand()`, dont la `CatalogSource` lit une liste ou un générateur
à la fois :

```php
$generator = new Generator(Catalog::onDemand($source), $limits, cache: 'var/cache/generator', checked: true);
```

Un tirage ne lit et ne compile alors que ce dont il se sert. Ni le temps ni la mémoire d'une lecture ne comptent dans les
limites, comme quand tout était lu d'avance ; le bac à sable et les limites tiennent de la même façon. Ne dites `checked`
que d'un catalogue qu'un `Generator` a accepté avec les mêmes limites, langue, grammaires et dés : les noms, les filtres
et la taille de ses gabarits ne sont plus regardés. `tilttek/generator-bundle` fait tout cela.

Une valeur d'état plus longue que `Draw::STATE_LENGTH` caractères arrête aussi le tirage avec `LimitExceeded`, puisque
le tirage suivant ne pourrait pas la rapporter.

Le temps se lit sur un `Timer`, par défaut `SystemTimer` : le temps de processeur du processus, par `getrusage()`. Une
machine occupée qui fait attendre son tour à un tirage n'entame pas sa limite. Aucune limite ne borne l'attente
elle-même, puisqu'un gabarit n'a rien à attendre : ni fichier, ni réseau, ni pause. Une application dont
la grammaire ou le hasard attend, un serveur par exemple, borne elle-même cette attente.

PHP lit le temps de processeur d'un processus, pas d'un fil. Là où des fils partagent le processus, avec FrankenPHP ou
tout PHP compilé pour les fils (ZTS), le travail des autres compterait : `SystemTimer` lit alors l'horloge monotone du
système, comme là où `getrusage()` est désactivée, et une attente compte. Relevez-y `milliseconds` et
`drawMilliseconds` si le serveur est souvent surchargé. Un PHP compilé pour les fils qui n'en fait tourner qu'un par
processus prend `new SystemTimer(threads: false)`.

Les limites de temps sont
vérifiées avant le rendu de chaque gabarit (chaque case d'une carte, chaque champ, chaque valeur d'un état), à chaque
tirage dans une liste et à chaque pas dans un gabarit : une boucle s'arrête au tour qui franchit une limite ([Le budget
d'un résultat](templates.md#le-budget-dun-résultat)). Le temps du tirage borne un tirage de nombreux résultats, ou un
tirage unique qui retombe sans cesse sur le même : vingt cartes demandées à un tirage unique s'arrêtent après une
seconde au lieu de tourner pendant dix.
