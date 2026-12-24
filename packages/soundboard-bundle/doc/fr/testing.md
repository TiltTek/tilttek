<!-- phil-dev source-sha256=a591f1974abe0cf8714b1c9fd42d4b7926874266400ea2c5c8abe6c76a2be7af -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
node --import ./tests/js/register.mjs --test 'tests/js/**/*.test.mjs'
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans serveur ni réseau : la planche et ses refus, le
formulaire de la télécommande, chaque signal et les noms cachés, les adresses des sources, les planches de la
configuration, le hub et les abonnements, et la configuration du bundle. La suite fonctionnelle, sous
`tests/Functional`, démarre une petite application avec FrameworkBundle, TwigBundle, TwigComponent et les recettes du
kit PHIL UX, en français : elle dessine les deux pages pour le meneur, un joueur et un auditeur, presse la télécommande
avec et sans JSON, et vérifie chaque refus, une origine étrangère et un jeton forgé compris. Dans le monodépôt,
Infection tient le paquet à 100 % des mutants couverts. Les tests de script, sous `tests/js`, font marcher le lecteur et
la télécommande avec des doublures des sons, du hub et de Stimulus.

## La cible de fuzz

`tests/Fuzz/soundboard-remote-order.php` découpe son entrée en champs du formulaire de la télécommande : un ordre ou
`InvalidValue`, jamais une autre erreur ; un ordre qui joue quelque chose le nomme, et une piste est une piste qu'une
liste peut contenir. `composer fuzz` la lance à partir du corpus sous `tests/Fuzz/corpus`.

## Tester une application qui utilise la planche

Donnez au bundle un `TableAccess` de test qui assoit qui le test choisit, et un hub qui garde ce qu'on lui pousse,
comme le fait la suite fonctionnelle. Une pression de la télécommande est un `POST` avec le champ `_token` à la valeur
que montre le formulaire et un en-tête `Origin` de l'application : le jeton est sans état.
