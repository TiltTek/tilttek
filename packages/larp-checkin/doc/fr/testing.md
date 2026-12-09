<!-- phil-dev source-sha256=3bcbbe30068a14188a65ddc161f6f673b1994b2e2a83cb12152728ca476af794 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données et sans réseau, sur une partie de quatre
participants, un questionnaire de deux questions et le registre en mémoire de phil/checkin. Les tests prennent chaque
borne à sa dernière valeur permise et à la première refusée, lisent chaque refus des formes stockées depuis le début de
son message, et vérifient avec le `CheckpointRules` du bundle lui-même qu'il admet exactement ceux qu'`EntryDesk` ne
refuse pas. Dans le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui utilise la bibliothèque

Construisez un `InMemoryRoster`, les `RulesQuizzes` de tilttek/larp-rules-quiz sur leurs magasins en mémoire, et
l'`InMemoryCheckInLedger` de phil/checkin ; ajoutez des passages au registre et lisez `SiteRegister`, ou évaluez des
règles avec `CheckpointRules`.

## La cible de fuzz

`tests/Fuzz/entry-rules.php` lit la forme stockée des règles d'une partie depuis n'importe quel texte JSON : des
règles ou `InvalidLarpCheckin`, jamais une autre erreur. Des règles réécrites se relisent dans la même forme, chaque
règle s'analyse pour le bundle, et chaque expression admet exactement les participants que ses refus laissent passer.
`composer fuzz` la lance depuis le corpus sous `tests/Fuzz/corpus`.

## Le banc

`tests/Benchmark/LarpCheckinBench.php` mesure, sur une partie de 5 000 participants dont la moitié à l'intérieur : des
règles de 100 points de contrôle de 20 factions relues, un titre jugé à la porte par le bundle et expliqué par le
poste d'accueil, la liste de sécurité, et le don de la partie. `composer bench` le lance.
