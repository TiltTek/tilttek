<!-- phil-dev source-sha256=099ec6ee9cd335807708d6d34454219a7e03e5086eb277dba5376366b9ffff6e -->
# Tests

## Les tests du paquet

```bash
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, couvre la configuration, les documents et leur cache, les libellés, les langues et
l'événement.

La suite fonctionnelle, sous `tests/Functional`, couvre une petite application : le tirage et son adresse, les refus, la
limite, la fiche, le composant et la commande.

Elle écrit aussi les exemples du README et de la page d'installation dans une application, et tire leur personnage. Dans
le monodépôt, Infection tient le paquet à 100 % de mutants couverts.

## Tester vos services

Une graine donne le même personnage à chaque fois : ouvrez son adresse dans un test fonctionnel, ou tirez-le.

```php
$character = $roller->roll($catalogue->get('lanterns.wanderer'), 'a-seed');
```

Comparez la forme d'un personnage plutôt que ses valeurs, qui changent avec une table. Pour `CharacterTaker`, vérifiez
qu'un visiteur n'a pas de bouton et qu'il est refusé quand le formulaire est envoyé, et que presser deux fois ne crée
qu'une fiche.
