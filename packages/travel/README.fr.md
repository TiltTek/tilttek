<!-- phil-dev source-sha256=72aaaecb42d82a83eb7e036d42c3bb905839c3980883a2f948c24fb4733814a7 -->
# tilttek/travel

**Les voyages, leurs durées et leurs dangers.**

tilttek/travel est une bibliothèque PHP. Elle découpe un itinéraire en étapes, une journée de marche chacune, selon
des règles versionnées : combien de temps le groupe avance dans une journée, ce que son allure fait à sa vitesse et à
sa fatigue, quels dangers peuvent le frapper et à quelle fréquence. Le coût de chaque terrain dépend du moyen de
transport : un col peut convenir aux marcheurs et arrêter un chariot. Une graine tire les dangers et rejoue exactement
le même voyage, et le temps fictif passé sur la route reste distinct du temps réel que la table met à le jouer.

- **Des étapes découpées depuis le vrai départ** : le retour est découpé depuis son propre départ, pas lu à rebours
  depuis l'aller, et la suite d'un voyage est recalculée depuis l'endroit où le groupe se trouve vraiment.
- **Le coût du terrain selon le transport** : les marcheurs, les cavaliers, les chariots et les bateaux ont chacun
  leur vitesse et leurs coûts ; un terrain qu'un transport ne nomme pas est infranchissable ; le plus rapide de
  plusieurs chemins est choisi pour un transport.
- **Allure, fatigue et rations** : l'allure que le groupe choisit fixe sa vitesse, sa fatigue et la chance d'un
  danger ; la fatigue ralentit le groupe ; chaque étape compte les rations mangées et perdues.
- **Des dangers tirés d'une graine** : chaque étape tire de son propre générateur, amorcé par les règles, leur
  version, la graine et le numéro de l'étape ; la même graine rejoue le voyage, et une étape plus loin garde son tirage
  quand une étape plus tôt change.
- **Des tables de dangers qui se souviennent** : un marqueur va de case en case, un mouvement par étape, comme sur une
  « hex flower », si bien qu'une tempête suit souvent un temps instable ; la graine rejoue aussi ce parcours, quelle
  que soit l'allure.
- **Des règles versionnées** : les règles portent un identifiant et une version, gardés par le voyage avec sa graine ;
  des règles, des terrains et des transports standard pour commencer, liés à aucun jeu publié.
- **Temps fictif et temps réel** : les étapes commencent et finissent en minutes fictives, avec les jours dont avancer
  un calendrier ; un journal garde l'heure réelle à laquelle chaque étape a été jouée.
- **Autour du voyage** : le tronçon que deux groupes partagent, le détour vers une source, une traversée par le bord de
  la carte gardée en un seul tronçon, le temps qu'une marée laisse sur une île, une épave à la dérive de veille en
  veille.
- **Aucun lieu réel requis** : un voyage compte des mètres entiers le long d'un itinéraire ; sa carte, facultative, est
  plate et inventée, jamais des latitudes et des longitudes.
- **Exact et vérifié** : les étapes se découpent en arithmétique entière seulement, au même mètre sur toute machine ;
  des entrées bornées ; passé au fuzz.
- **Sûr en worker** : des valeurs immuables, un planificateur sans état.

## État

| Partie | État |
|---|---|
| `Leg`, `Route` : les tronçons d'un voyage, inversés ou pris depuis une position | Implémenté et testé |
| `Transport` : vitesse et coûts des terrains, le chemin le plus rapide | Implémenté et testé |
| `Pace`, `PaceRule`, `Hazard`, `TravelRules` : les règles versionnées | Implémenté et testé |
| `HazardTable`, `HazardCell` : les tables de dangers qui se souviennent | Implémenté et testé, passé au fuzz |
| `Planner`, `Journey`, `Stage` : les étapes, leurs dangers et la suite d'un voyage | Implémenté et testé, passé au fuzz |
| `TravelLog` : les étapes jouées et leur heure réelle | Implémenté et testé |
| `StandardRules` : des règles, des terrains et des transports pour commencer | Implémenté et testé |
| `Itinerary`, `SharedStretch` : les tronçons que deux voyages partagent | Implémenté et testé |
| `Map\` : sentiers et détours, traversées par le bord de la carte | Implémenté et testé, passé au fuzz |
| `Sea\` : chaussées et marées, épaves à la dérive | Implémenté et testé, passé au fuzz |
| Le bundle : le calendrier avancé, la météo en chemin | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Voyages](doc/fr/journeys.md) | Itinéraires, transports, règles, étapes, dangers, les tables de dangers, la graine et les deux temps. |
| [Cartes, marées et dérive](doc/fr/geometry.md) | Tronçons communs, détours, bord de la carte, marées et épaves à la dérive. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et les cibles de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/travel
```

```php
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\Planner;
use Tilttek\Travel\Route;
use Tilttek\Travel\StandardRules;

$route = Route::of(new Leg(StandardRules::ROAD, 30_000), new Leg(StandardRules::FOREST, 40_000));
$planner = new Planner(StandardRules::rules());

$journey = $planner->plan($route, StandardRules::onFoot(), Pace::Normal, 'campaign-12', travellers: 4);

foreach ($journey->stages as $stage) {
    echo $stage->number, ': ', $stage->from, ' m to ', $stage->to, ' m', null === $stage->hazard ? '' : ', '.$stage->hazard->id, "\n";
}

echo $journey->days(), ' days, ', $journey->rations(), " rations\n";

$back = $planner->plan($route->reversed(), StandardRules::onFoot(), Pace::Normal, 'campaign-12-back', travellers: 4);
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
