<!-- phil-dev source-sha256=13fbd0a2d8e57a6c387909f0144fe6aecc78b3d14b0cc5e24c66e48cc65157ff -->
# Dates du monde

## Précision

Une `WorldDate` est une date du monde aussi précise que ce que les organisateurs en savent :

```php
WorldDate::day(1420, 3, 15);        // 1420-03-15
WorldDate::month(1420, 3);          // 1420-03
WorldDate::inYear(1420);            // 1420
WorldDate::decade(1425);            // 142X
WorldDate::century(1425);           // 14XX
WorldDate::fromString('142X~');     // a decade, approximate
```

Une année se trouve à un million de l'an 0 au plus, un mois de 1 à 100 et un jour de 1 à 1 000, les bornes de
`tilttek/fantasy-calendar`. L'an 0 existe, et les années d'avant sont négatives.

`flagged($approximate, $uncertain)` marque une date approximative — vers ce moment —, incertaine — peut-être à ce
moment —, ou les deux. `isExact()` est vrai pour un jour ni approximatif ni incertain ; toute autre date est floue.

## Texte

Le texte suit l'esprit d'EDTF : la date, puis `~` si elle est approximative, `?` si elle est incertaine, `%` pour les
deux.

| Texte | Date |
|---|---|
| `1420-03-15` | Un jour ; le mois et le jour prennent au moins deux chiffres. |
| `1420-03` | Un mois. |
| `1420`, `-1420`, `0` | Une année ; l'an 0 n'a pas de signe. |
| `142X` | La décennie de 1420 à 1429. |
| `-142X` | La décennie de -1429 à -1420. |
| `-0X` | La décennie de -9 à -1 ; l'an 0 appartient à `0X`. |
| `14XX`, `-14XX`, `-0XX` | Les siècles de 1400 à 1499, de -1499 à -1400, de -99 à -1. |
| `1420-03-15~`, `1420?`, `14XX%` | Approximative, incertaine, les deux. |

Une décennie ou un siècle est nommé par son année la plus proche de l'an 0. `toString()` écrit le texte canonique, que
`fromString()` relit en la même date ; les zéros de tête se lisent et ne se réécrivent pas.

## Les jours qu'une date couvre

`range($calendar)` donne le `Span` des jours qu'une date couvre dans le calendrier du monde : un jour, les jours d'un
mois, d'une année, d'une décennie ou d'un siècle. Un mois sans jours dans une année commune — une fête des années
bissextiles — est sauté aux bords d'une année ; demandé seul, une année où il n'a pas de jours, il est refusé. Une
décennie ou un siècle est coupé à la première et à la dernière année du calendrier. Une date que le calendrier n'a pas
est refusée par `InvalidLarpTimeline`, le refus du calendrier gardé comme exception précédente.

## Bornes

Une `Bound` commence ou termine une entrée :

| Borne | Texte | Sens |
|---|---|---|
| `Bound::known($date)` | la date | C'est arrivé à ce moment. |
| `Bound::unknown()` | vide | C'est arrivé, mais on ne sait pas quand : un règne de 1412 dont personne n'a noté la fin. |
| `Bound::open()` | `..` | Il n'y en a pas encore : une trêve toujours en vigueur, ou un passé sans début. |

Une fin ouverte et une fin inconnue restent distinctes en mémoire et dans la forme stockée : dater plus tard la fin du
règne ne change que cette entrée.
