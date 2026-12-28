<!-- phil-dev source-sha256=7a05d60620f2bef69ed954c9d4b3b1649b30b1a1b0920f6bd37ff10ba61550f4 -->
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

Ces suites sont écrites, et n'ont pas encore été lancées.

## Tester vos services

Une graine donne le même personnage à chaque fois : ouvrez son adresse dans un test fonctionnel, ou tirez-le.

```php
$character = $roller->roll($catalogue->get('lanterns.wanderer'), 'a-seed');
```

Comparez la forme d'un personnage plutôt que ses valeurs, qui changent avec une table. Pour `CharacterTaker`, vérifiez
qu'un visiteur n'a pas de bouton et qu'il est refusé quand le formulaire est envoyé, et que presser deux fois ne crée
qu'une fiche.
