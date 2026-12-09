<!-- phil-dev source-sha256=7df950362f7f74667c94717ee1457d69f66c0334ecaed396b1206f0ca09b2095 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données et sans réseau, sur des images qu'elle
dessine avec GD : une moitié gauche rouge et une moitié droite bleue, dans chaque format lu. Les tests prennent chaque
borne à sa dernière valeur permise et à la première refusée, comparent chaque disposition de 1 à 24 pixels, ronde et
carrée, avec chaque anneau, à la définition d'un pixel dans un cercle, relisent les pixels du PNG fait, et lisent
chaque refus des formes stockées depuis le début de son message. Dans le monodépôt, Infection tient le paquet à 100 %
des mutants couverts.

## Tester du code qui fait des jetons

Dessinez une petite image avec GD, ou gardez-en une parmi les fixtures de l'application, et faites son jeton avec un
modèle d'une case de 16 pixels : le test reste rapide. Donnez à `Template::pick()` un `Random\Randomizer` construit sur
un moteur à graine, comme `new Randomizer(new Mt19937(42))`, pour tirer les mêmes images à chaque fois.

## La cible de fuzz

`tests/Fuzz/token-template.php` lit la forme stockée d'un modèle depuis n'importe quel texte JSON : un modèle ou
`InvalidToken`, jamais une autre erreur. Une forme réécrite se relit en la même forme, et la disposition du modèle
peint chaque pixel de chaque rangée au plus une fois, dans la rangée. `composer fuzz` la lance depuis le corpus sous
`tests/Fuzz/corpus`.

## Le banc d'essai

`tests/Benchmark/TokenMakerBench.php` mesure la disposition du plus grand jeton rond, 2 048 pixels avec son anneau, et
un jeton de quatre cases de 140 pixels fait à partir d'un portrait de 1 200 par 1 600. `composer bench` le lance.
