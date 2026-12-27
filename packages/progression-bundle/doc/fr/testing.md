<!-- phil-dev source-sha256=6c3f96b61bb264401ba2d46a46dc63891fa2dd5a58a902dfc1c12fe1191f4c8b -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

Les tests unitaires couvrent la configuration et les services, les tables et l'écouteur de schéma, les trois magasins
DBAL sur SQLite en mémoire par des copies des cas de test de contrat de la bibliothèque, les événements, les fonctions
Twig, les commandes et le module de vie privée. Le test fonctionnel démarre une petite application (FrameworkBundle
avec son traducteur, DoctrineBundle sur SQLite, TwigBundle, `phil/privacy-bundle`, `tilttek/activity-bundle`) et
enregistre des activités : niveaux, un jalon, une annulation, le rendu des gabarits, le balayage, la commande d'affichage
et un membre exporté puis effacé. Dans le monodépôt, Infection maintient le bundle à 100 % des mutants couverts.

`phil/privacy-bundle` est une intégration facultative, non installée avec le bundle : ses tests, et son bundle dans
l'application de test, sont sautés avec leur raison quand il manque, et un test vérifie qu'aucun module de vie privée
n'est alors enregistré.

## Tester une application qui l'utilise

Configurez `store: memory` dans l'environnement de test, enregistrez des activités par `Tilttek\Activity\Journal`, puis
lisez `Tilttek\Progression\Progression`. Figez le service `clock` pour tester les séries et les saisons.

## La migration de la collation

`ServerProgressionTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit deux
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents s'écrivent à côté. Les URL sont
lues dans `TILTTEK_PROGRESSION_TEST_MYSQL_URL` et `TILTTEK_PROGRESSION_TEST_POSTGRESQL_URL`, sinon dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
