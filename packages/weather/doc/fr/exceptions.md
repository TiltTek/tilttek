<!-- phil-dev source-sha256=554b48b8e6bba865f7430e7f3d1efcb57569d84dd90c90525a4504302171ce20 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Weather\Exception\WeatherException`. Une prévision laisse aussi
passer les exceptions de `tilttek/generator`, sous sa propre `GeneratorException` : une limite dépassée
(`LimitExceeded`), ou une prévision de moins d'un jour (`InvalidDefinition`).

| Exception | Lancée quand | Message |
|---|---|---|
| `InvalidClimate` | Des climats sont inutilisables : un document qui ne s'analyse pas ou de plus de 1 Mio, une valeur du mauvais genre ou hors de sa plage, un identifiant, un libellé manquant pour une langue, un voisin, une saison ou une condition non déclaré, un lancer quotidien que `tilttek/dice` ne lit pas. | `zones.arid.seasons.hot.high: 20 is not a whole number from 25 to 80` |
| `UnknownClimate` | Un état, une recherche ou un `Weather` nomme une zone, une saison d'une zone, une condition ou une langue que les climats ne déclarent pas. | `The zone "polar" is not declared; the climates know "temperate", "boreal", "mediterranean", "arid", "tropical".` |
| `InvalidState` | Un état est illisible : ni zone ni saison, une condition qui n'est pas un texte, une température qui n'est pas un nombre entier de degrés de -200 à 200. | `The state of the weather holds its temperature as a whole number of degrees.` |
| `InvalidReading` | Des relevés de neige ou de vent sont inutilisables : une profondeur, une distance, une direction, une durée ou un exposant hors de sa plage, aucun relevé ou trop, deux profondeurs pour un même endroit. | `The direction of a wind is from 0 to 360 degrees.` |
