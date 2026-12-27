<!-- phil-dev source-sha256=b91b82511ded4c6d32df7ad139ee8716ab21dc5a77d6a3d1e1a3c6679ec88109 -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

`tests/Unit` couvre la ligne du journal, `DiceRolls`, les deux journaux (celui de Doctrine sur SQLite en mémoire),
`DiceMacros` et les deux stockages de macros, la contrainte, le champ, l'extension Twig et le gabarit, et la
configuration. `tests/Functional` démarre un noyau avec FrameworkBundle, TwigBundle et DoctrineBundle sur SQLite, puis
lance, rejoue, produit le rendu et valide à travers le conteneur. Dans le monodépôt, Infection tient le bundle à 100 %
de mutants couverts.

## Tester une application qui lance des dés

Réglez `store: memory` dans l'environnement de test, et construisez `DiceRolls` avec un `Randomizer` doté d'un germe ou
scénarisé là où un test doit connaître les dés ; `MockClock` date les lancers.

## La migration de la collation

`ServerBinaryKeysTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit des lignes dans
chacune, les amène aux tables de l'écouteur, et vérifie que chaque ligne est gardée, qu'il ne reste rien à migrer et que
des identifiants qui diffèrent par la casse ou les accents restent séparés. `FinalSpacesTestCase` fait de même pour des
identifiants qui diffèrent par des espaces finales, sur MySQL et sur SQLite. Les URL sont lues dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
