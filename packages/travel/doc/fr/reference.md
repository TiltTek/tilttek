<!-- phil-dev source-sha256=b07e667f3cecc6b877c5154a66a0330551770ea15ca89627ba4c4517a6080691 -->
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
| `Exception\TravelExceptionInterface` | Toute exception de la bibliothèque. |
| `Exception\InvalidTravel` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\ImpassableTerrain` | Un terrain que le transport ne franchit pas. |
