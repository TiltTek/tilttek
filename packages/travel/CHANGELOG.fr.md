<!-- phil-dev source-sha256=1d0809ce34b296bac07dd3ac33b0c10b3602dcaf1607e503abdc988726ab0467 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/travel` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Leg` et `Route` : les tronçons d'un voyage, un terrain et des mètres entiers chacun ; `reversed()`, `from()` le
  reste de l'itinéraire depuis une position, `terrainAt()`.
- `Transport` : une vitesse en terrain facile et un coût par terrain, en pour cent ; un terrain non nommé est
  infranchissable ; `movingMinutes()` et `quickest()` comparent les chemins vers un même endroit.
- `Pace`, `PaceRule`, `Hazard` et `TravelRules` : des règles versionnées avec la durée de déplacement et la durée
  fictive d'une étape, la chance de danger, ce que chaque allure fait à la vitesse, à la fatigue et aux dangers, des
  dangers pondérés par terrain avec leur retard, leur fatigue et leurs rations, les rations d'un voyageur et la vitesse
  perdue à la fatigue.
- `Planner`, `Journey` et `Stage` : les étapes découpées depuis le départ de l'itinéraire donné, en arithmétique
  entière ; le danger de chaque étape tiré de son propre générateur, amorcé par les règles, leur version, la graine et
  le numéro de l'étape ; `continueFrom()` la suite d'un voyage depuis l'endroit où se trouve le groupe ; des minutes
  fictives et les jours franchis ; une cible de fuzz.
- `TravelLog` : les étapes jouées, chacune avec son heure réelle, et le temps fictif atteint.
- `StandardRules` : des règles, dix terrains et quatre transports, écrits pour cette bibliothèque.
- `Exception\TravelExceptionInterface`, `Exception\InvalidTravel` et `Exception\ImpassableTerrain`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
