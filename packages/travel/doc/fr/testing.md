<!-- phil-dev source-sha256=184d1dd7fa4ed87c12ad8d4eb24dbce7f4778e62c4ef7c78227cb1bda0eec4bb -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à la première refusée, planifie l'aller et le retour du même
sentier, lit les étapes d'un voyage pour une graine fixe, suit le parcours d'une table de dangers, reprend les
exemples des cartes, des marées et de la dérive, et fixe les règles et les transports standard. Dans le monodépôt,
Infection maintient le paquet à 100 % des mutants couverts.

## Tester du code qui planifie des voyages

Construisez de petites règles à vous plutôt que de compter sur les règles standard, qui peuvent recevoir une nouvelle
version : une chance de danger de 0 ou de 100, un seul danger, des vitesses rondes. Donnez une graine fixe : la même
graine planifie le même voyage.

## Les cibles de fuzz

`tests/Fuzz/journey.php` tire le transport, l'allure et, à partir de 128, une table de dangers du premier octet de son
entrée, et un tronçon de chaque groupe de trois octets qui suit : un voyage, `InvalidTravel` ou `ImpassableTerrain`,
jamais une autre erreur. Les étapes se suivent sans trou du départ de l'itinéraire à sa fin, à une étape des règles
d'écart, seule la dernière arrivant, aucune ne se déplaçant plus longtemps que les règles le permettent, chacune sur
une case de la table s'il y en a une, son danger celui de cette case ou aucun ; la même entrée rejoue le même voyage.

`tests/Fuzz/geometry.php` lit son entrée comme des nombres de quatre octets : un sentier et un lieu, une carte dont les
bords se rejoignent, une chaussée et une dérive, chacun une valeur ou `InvalidTravel`. Un détour quitte le sentier sur
le sentier, à une distance qui ne dépasse celle d'aucun de ses points ; aucun trait d'une traversée ne sort de la carte
ni ne fait le grand tour ; une visite revient avant la mer ; une dérive finit sur son dernier repère.

`composer fuzz` exécute les deux à partir du corpus sous `tests/Fuzz/corpus`.
