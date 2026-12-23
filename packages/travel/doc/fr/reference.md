<!-- phil-dev source-sha256=34fae89b86f913af8abb4dee2aea87a0ea54666850cfdf9f96f2ded10b831735 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Leg` | Un tronçon d'un seul terrain, en mètres entiers. |
| `Route` | Les tronçons d'un voyage : `of()`, `reversed()`, `from()`, `terrainAt()`. |
| `Transport` | Une vitesse et des coûts de terrain : `canCross()`, `costOf()`, `blockedOn()`, `movingMinutes()`, `quickest()`. |
| `Pace` | Lente, normale, rapide : l'allure que le groupe choisit. |
| `PaceRule` | Ce que fait une allure : vitesse, fatigue, chance de danger. |
| `Hazard` | Ce qui peut arriver au groupe : poids, terrains, retard, fatigue, rations ; `canHappenOn()`. |
| `HazardCell` | Une case d'une table de dangers : son danger ou aucun, ses mouvements selon leur poids ; `moveFor()`. |
| `HazardTable` | Une table de dangers qui se souvient : ses cases et le départ de son marqueur ; `cell()`. |
| `TravelRules` | Les règles versionnées : durée d'une étape, chance de danger, allures, dangers, rations, fatigue, table de dangers ; `pace()`, `hazard()`, `hazardsOn()`. |
| `StandardRules` | Des règles, des terrains et des transports pour commencer : `rules()`, `onFoot()`, `horse()`, `wagon()`, `boat()`, `transports()`. |
| `Planner` | Les étapes d'un itinéraire selon les règles : `plan()`, `continueFrom()`. |
| `Journey` | Un voyage planifié et ce qui le rejoue : `stage()`, `lastStage()`, `endsAt()`, `minutes()`, `days()`, `rations()`, `fatigue()`, `hazardous()`. |
| `Stage` | Une étape : positions, temps fictifs, déplacement et retard, danger, fatigue, rations, arrivée, case de la table de dangers. |
| `TravelLog` | Les étapes jouées et leur heure réelle : `of()`, `played()`, `next()`, `playedStages()`, `playedAt()`, `fictionalNow()`, `realSeconds()`. |
| `Itinerary` | Un itinéraire et les lieux que joignent ses tronçons : `positions`, `reversed()`, `sharedWith()`. |
| `SharedStretch` | Un tronçon que deux itinéraires parcourent : ses lieux, ses positions sur chacun, s'ils vont dans le même sens. |
| `Map\MapPoint` | Un endroit sur une carte plate et inventée : mètres à l'est et au nord ; `equals()`, `metresTo()`. |
| `Map\Track` | Un sentier tel qu'il est dessiné : `through()`, `route()`, `detourTo()`. |
| `Map\Detour` | Un détour : où il quitte le sentier, à quelle distance est le lieu, les mètres qu'il ajoute. |
| `Map\WrappedMap` | Une carte dont les bords est et ouest ne font qu'un : `place()`, `crossing()`. |
| `Map\Crossing` | Le chemin le plus court entre deux lieux d'une telle carte : ses mètres, ses traits ; `leg()`. |
| `Map\Stroke` | Une ligne droite à dessiner. |
| `Sea\Causeway` | Une chaussée que chaque marée basse dégage : `visit()`. |
| `Sea\CausewayVisit` | Une traversée et le retour avant la mer : ouverture, marée basse, départ, dernière minute pour repartir, minutes sur place. |
| `Sea\Current` | Un cap, une vitesse et leurs minutes. |
| `Sea\Drift` | Une épave laissée aux courants : `marks()`, `at()`. |
| `Sea\DriftMark` | Où se trouve l'épave à une minute fictive. |
| `Exception\TravelExceptionInterface` | Toute exception de la bibliothèque. |
| `Exception\InvalidTravel` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\ImpassableTerrain` | Un terrain que le transport ne franchit pas. |
