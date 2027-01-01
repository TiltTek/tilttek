<!-- phil-dev source-sha256=414db5aa495b1854564d57caed206dfe7443353b93b7e762ce627141f5f51829 -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests/Unit tests/Functional
node --test tests/js
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau ni réseau : les dés offerts et les expressions des choix,
les descriptions des faces, les annonces en anglais et en français, la vue du formulaire et la configuration. Le test
fonctionnel démarre une petite application — TilttekDiceBundle avec une pièce, ses libellés en français, et Twig — et
dessine le formulaire avec un jet. Les scripts du contrôleur sont testés avec l'exécuteur de tests de Node. Dans le
monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## La suite de navigateur

La suite sous `tests/Browser` pilote un Chrome sans interface avec Panther : l'expression suit le choix, les boutons
font varier le nombre de dés, les jets d'une tour de dés sont annoncés dans la région polie, les cibles font au moins
44 pixels, rien n'est lu à voix haute par défaut, et le lancer ne bouge pas sous `--force-prefers-reduced-motion`. Elle
s'exécute à part des autres suites, avec un chromedriver dans le chemin et le Stimulus du fichier de verrou npm de son
dossier :

```sh
npm ci --ignore-scripts --prefix tests/Browser
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Browser
```

Elle est ignorée quand l'un ou l'autre manque. Dans le monodépôt, `composer test:browser` exécute les deux commandes.
