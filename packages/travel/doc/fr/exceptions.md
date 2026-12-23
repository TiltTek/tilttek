<!-- phil-dev source-sha256=94562d24442434effbc0c7ca8da9c5b742a37af979e9b65092f9a89238678f02 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\TravelExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Lancée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidTravel` | Un identifiant ou un terrain n'est pas un slug de 64 octets au plus ; une version n'est pas un à trois nombres joints par des points ; un nombre sort de ses bornes ; un itinéraire n'a aucun tronçon ou plus de 1 000 ; les règles oublient une allure, donnent une règle pour autre chose, contiennent un danger deux fois ou plus de 200 ; un `Itinerary` n'a pas un lieu de plus que son itinéraire n'a de tronçons ; un sentier, une carte, une marée ou une dérive n'a pas la forme voulue, ou une dérive reçoit une minute qu'elle ne couvre pas ; une traversée joint un lieu à lui-même ; un voyage prend plus de 1 000 étapes ; `continueFrom()` reçoit une étape que le voyage n'a pas ou sa dernière ; une étape est jouée après la dernière ou avant l'étape d'avant. Étend `InvalidArgumentException`. | `The travellers of a journey is 1 to 1000, not 0.` |
| `Exception\ImpassableTerrain` | Un itinéraire traverse un terrain que le transport ne nomme pas, ou `costOf()` en reçoit un. Étend `DomainException`. | `The transport "wagon" cannot cross the terrain "swamp".` |
