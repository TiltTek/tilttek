<!-- phil-dev source-sha256=9f2931b235046e3d87adc2d1033c9f226a4fb152e11ac0af3b6486739745e179 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\TravelExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Lancée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidTravel` | Un identifiant ou un terrain n'est pas un slug de 64 octets au plus ; une version n'est pas un à trois nombres joints par des points ; un nombre sort de ses bornes ; un itinéraire n'a aucun tronçon ou plus de 1 000 ; les règles oublient une allure, donnent une règle pour autre chose, contiennent un danger deux fois ou plus de 200 ; un voyage prend plus de 1 000 étapes ; `continueFrom()` reçoit une étape que le voyage n'a pas ou sa dernière ; une étape est jouée après la dernière ou avant l'étape d'avant. Étend `InvalidArgumentException`. | `The travellers of a journey is 1 to 1000, not 0.` |
| `Exception\ImpassableTerrain` | Un itinéraire traverse un terrain que le transport ne nomme pas, ou `costOf()` en reçoit un. Étend `DomainException`. | `The transport "wagon" cannot cross the terrain "swamp".` |
