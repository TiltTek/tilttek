<!-- phil-dev source-sha256=a640109b322b1992fa6a536c2bf5d2020d21653c2d6bfb284a9465311342e23e -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les séries et les
séances vivent dans `Store\InMemorySessionStore`, et l'horloge est la `MockClock` de `symfony/clock`, réglée à chaque
moment dont un test a besoin. Les tests traversent un changement d'heure à `America/Toronto`, pour que l'horloge murale
des séances soit vérifiée. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

Une application teste son propre `SessionStore` selon les règles du [stockage](extension-points.md#le-stockage) : rien
pour un identifiant jamais gardé, une nouvelle série ou séance gardée une fois, une version périmée refusée, la version
augmentée de un à chaque écriture, les réponses relues par membre, chaque `SessionQuery` donnant les séances que
`SessionQuery::matches()` accepte, les plus anciennes d'abord, une requête qui reprend après une séance donnant celles
qui la suivent, `toRemind()` ne donnant que les séances planifiées d'une série dont le rappel est dû dans la fenêtre,
après le curseur, et `countComing()` ne comptant que les séances planifiées après le moment auxquelles le membre joue
encore ou qu'il dirige.
