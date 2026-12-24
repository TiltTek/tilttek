<!-- phil-dev source-sha256=bf828f24cd47965840ae9258dc4d6cf49b4e3c5701cb162d6e8f80e81aab63a0 -->
# tilttek/hexcrawl

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/hexcrawl/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/hexcrawl)

**Générer le pays d'une exploration à hexagones à partir d'un germe : relief, niveau de la mer et rivières, avec les
montées et les traversées de rivière de chaque trajet.**

tilttek/hexcrawl dessine et lit le pays d'une carte d'hexagones. Il tire un relief d'un germe et de quelques octaves —
grandes régions, détails fins — dont les réglages sont gardés avec la carte de campagne, pour qu'un autre meneur de jeu
retrouve le même relief ou change une octave en gardant les autres. Il fixe le niveau de la mer selon la proportion de
terres demandée, pour comparer un archipel et un continent sur le même relief. Il fait descendre une rivière par la
pente la plus forte jusqu'à la mer, une cuvette, un replat ou le bord de la carte. Sur un trajet, il additionne les
mètres de montée et de descente, liste les traversées de rivière encore à préparer, et simplifie un long tracé pour la
carte régionale en gardant le gué choisi par le meneur de jeu.

Il place aussi ce que le groupe rencontre. Il trouve le chemin le moins coûteux entre deux lieux, autour d'un marais
quand la route coûte moins, et l'hexagone où finit une journée de marche. Il distingue les îles, avec leurs côtes, leurs
lacs et l'endroit où écrire leur nom. Il contrôle la frontière d'un royaume et trouve les villages frontaliers. D'un
belvédère, il donne une direction et rien de plus ; d'un phare, les hexagones éclairés. Il espace des sanctuaires sur
une carte, donne son relais à chaque hameau, et réunit les traces d'une créature en zones de rencontre.

Tous les calculs sont en entiers : les mêmes réglages donnent le même relief sur toute machine. La seule exception est
le secteur d'un phare, dont les sinus et les cosinus sont arrondis au milliardième avant de multiplier des coordonnées
entières. Les coordonnées sont celles de [`tilttek/grid`](https://github.com/TiltTek/grid). C'est une bibliothèque PHP
simple, sans base de données ni cadriciel.

## État

| Partie | État |
|---|---|
| `Relief\ReliefSettings`, `Relief\Octave`, `Relief\ReliefGenerator` : un relief tiré d'un germe, gardé et redessiné | Implémenté et testé |
| `Relief\HeightMap` : les altitudes d'une carte, générées ou déclarées | Implémenté et testé |
| `Relief\Shoreline` : le niveau de la mer à la main ou par proportion de terres | Implémenté et testé |
| `River\River`, `River\Crossings` : les rivières par la pente la plus forte, et les traversées d'un trajet | Implémenté et testé |
| `Route\Route`, `Route\Climb` : la montée et la descente d'un trajet | Implémenté et testé |
| `Route\Trace` : un tracé simplifié pour la carte régionale, par ses étapes | Implémenté et testé |
| `Relief\Belts`, `Relief\Facet` : les étages de végétation, et l'altitude d'un lieu sur une pente | Implémenté et testé |
| `Route\CostMap`, `Route\PathFinder`, `Route\Camp` : le chemin le moins coûteux, et où finit une journée de marche | Implémenté et testé |
| `Island\Islands` : les îles d'une carte, leurs côtes, leurs lacs et leurs noms | Implémenté et testé |
| `Border\Border`, `Border\Frontier` : les frontières qui se croisent, et les villages frontaliers | Implémenté et testé |
| `Place\Bearing`, `Place\Lighthouse` : l'indice d'un belvédère, et le secteur d'un phare | Implémenté et testé |
| `Place\Relays`, `Place\Spacing`, `Place\EncounterZones` : les relais, les lieux espacés, les zones de rencontre | Implémenté et testé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis et installation. |
| [Relief](doc/fr/relief.md) | Réglages, octaves, générateur, cartes d'altitudes, niveau de la mer, étages de végétation et facettes. |
| [Rivières](doc/fr/rivers.md) | Les rivières par la pente la plus forte, où elles s'arrêtent, et les traversées d'un trajet. |
| [Trajets et tracés](doc/fr/routes.md) | Les trajets, leur montée et leur descente, le chemin le moins coûteux, les bivouacs, et les tracés simplifiés pour la carte régionale. |
| [Îles](doc/fr/islands.md) | Les îles d'une carte, leurs côtes et leurs lacs, et où écrire leur nom. |
| [Frontières](doc/fr/borders.md) | Les frontières qui se croisent, le côté où se trouve un lieu, et les villages frontaliers. |
| [Lieux](doc/fr/places.md) | L'échelle d'une carte, les belvédères, les phares, les relais, les lieux espacés et les zones de rencontre. |
| [Calculs longs](doc/fr/long-computations.md) | Ce qui prend des secondes aux bornes, un long tracé simplifié en tâche de fond, et une borne plus basse pour les tracés envoyés par des membres. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | `InvalidMap` et ses messages. |
| [Tests](doc/fr/testing.md) | Les tests du paquet et ses cibles de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Relief\ReliefGenerator;
use Tilttek\Hexcrawl\Relief\ReliefSettings;
use Tilttek\Hexcrawl\Relief\Shoreline;
use Tilttek\Hexcrawl\River\Crossings;
use Tilttek\Hexcrawl\River\River;
use Tilttek\Hexcrawl\Route\Climb;
use Tilttek\Hexcrawl\Route\Route;

$settings = ReliefSettings::broadRegions('vale-of-ash', 40, 30, OffsetLayout::OddRows);
$kept = $settings->toArray();                              // stored with the campaign map
$map = new ReliefGenerator()->generate(ReliefSettings::fromArray($kept));

$coast = Shoreline::forLandShare($map, 60);                // a continent; 25 for an archipelago
$river = River::from($coast, new Axial(12, 4));            // down to the sea, a basin, a flat or the side
$route = new Route([new Axial(15, 5), new Axial(15, 4), new Axial(15, 3)]);
$bridge = new Axial(15, 4);

Climb::along($map, $route)->ascent;                        // the metres the party climbs on its route
Crossings::unprepared($route, $river, [$bridge]);          // where the game master still says how to cross
```

Simplifier un tracé est quadratique dans le pire cas : 10 000 hexagones, le plus que prend `Route\Trace`, ont demandé
17,9 secondes. Simplifiez un long tracé en tâche de fond, et fixez une borne plus basse pour les tracés envoyés par des
membres : [Calculs longs](doc/fr/long-computations.md) montre comment avec Symfony Messenger.

## Prérequis

PHP 8.5 ou une version plus récente, et `tilttek/grid`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
