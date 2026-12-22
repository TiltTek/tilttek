<!-- phil-dev source-sha256=a447bf2399fadbb69f14d478bb3981861b75e7d3dc744f02c457026eeb415268 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/weather` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `WeatherTable::absorbing()` et `AbsorbingCondition` : les conditions qui ne deviennent jamais une autre dans une
  saison d'une zone, et celles qui y mènent, pour avertir la personne qui écrit les climats.
- `Snow\SnowEstimate` et `Snow\SnowReading` : la neige à un endroit entre des refuges où elle a été mesurée, chacun
  comptant en proportion inverse de sa distance ; sur un refuge, son propre relevé, distingué d'une estimation.
- `Wind\PrevailingWind`, `Wind\WindReading` et `Wind\CompassPoint` : le vent dominant de plusieurs quarts, par leur
  moyenne circulaire, pondérée par leurs durées ; aucun quand les vents s'annulent.
- `Exception\InvalidReading` : des relevés de neige ou de vent inutilisables.

## 0.1.6-alpha - 2026-12-22
