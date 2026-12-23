<!-- phil-dev source-sha256=692a2c8c55a2c547c3ef5963710b2b01c8dbf36dc082984e5882f8b98aff0214 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Weather` | Fait la prévision des jours suivants à partir d'un état, dans une langue. |
| `WeatherState` | La zone, la saison, ainsi que la condition et la température que le dernier jour a laissées ; lu depuis un tableau de textes et écrit dans un tableau de textes. |
| `Forecast` | Les jours d'une prévision et l'état que laisse le dernier. |
| `Day` | La condition, le libellé, la température, la zone et la saison d'un jour ; la température en Fahrenheit. |
| `Climates` | Les langues, conditions, saisons et zones déclarées, chaque référence vérifiée ; les climats livrés. |
| `ClimateReader` | Lit des climats depuis du YAML, un fichier ou un document décodé, en nommant l'endroit de chaque problème. |
| `Condition` | Une condition météorologique : ses libellés, son décalage de température et ses voisins. |
| `Season` | Une saison et ses libellés. |
| `Zone` | Une zone climatique : ses libellés, ses saisons, sa persistance et son lancer quotidien. |
| `SeasonalClimate` | Ce qu'une saison apporte à une zone : sa plage de températures et les poids de ses conditions. |
| `WeatherTable` | Écrit des climats sous forme de table à mémoire de `tilttek/generator` : un catalogue, un document ou un fichier YAML ; les fichiers livrés. |
| `AbsorbingCondition` | Une condition qui ne devient jamais une autre dans une saison d'une zone, et celles qui y mènent. |
| `Snow\SnowReading` | La neige mesurée à un lieu, et sa distance de l'endroit d'une estimation. |
| `Snow\SnowEstimate` | La neige à un endroit entre des relevés, ou le relevé de l'endroit lui-même. |
| `Wind\WindReading` | D'où venait un vent pendant un quart de veille, et combien de temps. |
| `Wind\PrevailingWind` | La moyenne circulaire de plusieurs vents, sa constance et ses relevés. |
| `Wind\CompassPoint` | Les huit points de la rose des vents. |
| `Exception\WeatherException` | L'interface de chaque exception de la bibliothèque. |
| `Exception\InvalidClimate` | Des climats inutilisables. |
| `Exception\UnknownClimate` | Un nom que les climats ne déclarent pas. |
| `Exception\InvalidState` | Un état illisible. |
| `Exception\InvalidReading` | Des relevés de neige ou de vent inutilisables. |
