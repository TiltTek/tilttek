<!-- phil-dev source-sha256=393aadad80d6b5cb94b6d52f06e1e4e29e77a00ebf755df9c77403c1c69a70cc -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les questionnaires
sont construits en code, la progression vit dans `InMemoryProgressStore`, l'horloge est la `MockClock` de
`symfony/clock` et les tirages emploient un moteur `Mt19937` initialisé par un germe. Les tests prennent chaque borne à
sa dernière valeur permise et à la première refusée. Dans le monodépôt, Infection maintient le paquet à 100 % de
mutants couverts.

## Tester le code qui exécute le questionnaire

Bâtissez `RulesQuizzes` sur un `InMemoryRulesQuizCatalog`, un `InMemoryProgressStore`, un répartiteur qui enregistre les
événements et une horloge qu'on peut déplacer ; donnez-lui un `Drawer` bâti sur un générateur aléatoire initialisé par
un germe pour connaître les questions tirées. Répondez à chaque question, puis lisez les événements, le résultat et
l'autorisation.

## La cible de fuzzing

`tests/Fuzz/rules-quiz.php` est la cible de fuzzing du questionnaire lu à partir de valeurs simples : tout texte JSON
donne un questionnaire ou `InvalidRulesQuiz`, jamais une autre erreur ; chaque question lue se retrouve sous son
identifiant ; et un tirage compte le nombre demandé avec chaque question obligatoire. `composer fuzz` l'exécute à
partir du corpus sous `tests/Fuzz/corpus`.

## Le banc d'essai

`tests/Benchmark/RulesQuizBench.php` mesure les chemins critiques sur le plus grand questionnaire, 500 questions sur 250
sujets dont 100 sont tirées avec 10 obligatoires : un tirage contre une mémoire de 250 sujets, un essai commencé et
répondu par le service, et une progression de 99 réponses relue à partir de sa forme stockée. `composer bench`
l'exécute.
