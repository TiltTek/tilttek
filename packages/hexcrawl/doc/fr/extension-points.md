<!-- phil-dev source-sha256=058a42163b1e77dacd44a63150adcc9bdc75794eb1a036cf67caa383cc2f86b7 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder le relief d'une carte | Gardez `ReliefSettings::toArray()` avec la carte, et relisez-le avec `ReliefSettings::fromArray()`. |
| Employer des altitudes dessinées ailleurs | Donnez-les à `HeightMap::fromRows()`, rangée par rangée. |
| Choisir les profils d'un site | Construisez des `ReliefSettings` avec vos propres octaves ; `broadRegions()` et `rugged()` en sont deux exemples. |
| Choisir les règles de déplacement | Donnez à `CostMap::fromTerrains()` le coût de chaque terrain, ou aucun coût là où personne ne passe. |
| Traduire un indice | Traduisez la valeur de `Compass`, `north-east` par exemple. |

Le condensé et l'interpolation du générateur, l'ordre dans lequel une rivière choisit entre deux dénivellations aussi
grandes et un chemin entre deux hexagones de même coût, et le condensé de `Spacing` font partie du contrat : les changer
changerait chaque relief, rivière, chemin et placement tirés de réglages gardés.
