<!-- phil-dev source-sha256=fc696f90275fe4a79b2cd5b578651a51fa6aaba42d41680f48689e1a59244365 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, joue des sorties de leur proposition à leur
compte rendu, laisse un autre auteur enregistrer entre une lecture et une écriture, et fixe ce que les meneurs et les
joueurs lisent des comptes rendus et de la carte. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants
couverts.

`tests/Unit/Store/WestMarchesStoreContractTestCase.php` tient ce que chaque magasin promet : copiez-le à côté de votre
magasin, et donnez-lui un magasin vide.

## Tester du code qui mène une campagne ouverte

Utilisez `Store\InMemoryWestMarchesStore`, et donnez à chaque proposition, inscription et compte rendu une date fixe.

## La cible de fuzz

`tests/Fuzz/marches.php` tire du premier octet de son entrée la limite des sorties qu'un meneur tient, puis une action
de chaque groupe de trois octets qui suit : des résultats ou l'exception propre à la bibliothèque, jamais une autre
erreur. Un personnage est sur une seule sortie ouverte au plus, et seulement s'il est actif ; un groupe reste dans sa
taille ; ni lui ni sa liste d'attente n'ont son meneur ou deux fois un joueur ; seule une sortie ouverte a une liste
d'attente ; aucun meneur ne tient plus de sorties que permis, ni aucune une fois retiré ; le groupe garde un meneur
actif ; une correction ne bouge rien de déjà compté ; et les joueurs ne lisent ni secret de la carte ni notes d'un
compte rendu. `composer fuzz` la lance depuis le corpus sous `tests/Fuzz/corpus`.
