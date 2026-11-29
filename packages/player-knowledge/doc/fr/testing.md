<!-- phil-dev source-sha256=cb2fa34e2ce2a4b6d072e500697ed13c0f70524fcc6c9a2a08a47e809ffde747 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les secrets et les
révélations vivent dans `Store\InMemoryKnowledgeStore`. Les tests prennent chaque borne à sa dernière valeur permise et
à la première refusée. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

Une application teste son propre `KnowledgeStoreInterface` contre les règles du [magasin](extension-points.md#le-magasin) :
rien pour un identifiant jamais gardé, un nouveau secret gardé une fois, un secret périmé refusé à l'enregistrement et à
la suppression, la version augmentée de un à chaque écriture, un secret effacé avec ses révélations, des révélations
gardées toutes ou aucune et refusées deux fois pour le même connaisseur, et chaque liste dans l'ordre où elle a été
gardée.

## La cible de fuzzing

`tests/Fuzz/knower-key.php` est la cible de fuzzing des clés de connaisseur : tout texte est refusé avec les exceptions
de la bibliothèque, ou donne un connaisseur dont la clé est le texte lu et qui se relit comme le même connaisseur.
`composer fuzz` l'exécute.

## Bancs d'essai

`tests/Benchmark/KnowledgeBench.php` lit l'instantané d'un personnage dans une campagne de 2 000 secrets, dont la moitié
sont révélés, comme le fait une page à chaque affichage, et filtre avec lui 1 000 entrées exigeant jusqu'à trois secrets
chacune. Sur PHP 8.5 sans cache d'opcodes, avec le magasin des tests : l'instantané en environ 0,6 ms, le filtre en
environ 0,35 ms.
