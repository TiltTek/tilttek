<!-- phil-dev source-sha256=61247b49148329c83f832cc5761d97726d3dcc53feb42c911e037d2b7de7c479 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, envoie des lettres entre correspondants et du
meneur, fait avancer les jours, et intercepte, relâche, retarde et perd des lettres, avec des sceaux et un chiffre des
tests. Dans le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui se sert du courrier

Utilisez `Store\InMemoryMailStore`, donnez à chaque lettre une date fixe, et passez un chiffre à vous qui chiffre d'une
façon que le test peut lire.

## La cible de fuzz

`tests/Fuzz/mail.php` tire du premier octet de son entrée combien de jours met une lettre, puis une action de chaque
groupe de trois octets qui suit : des résultats ou l'exception de la bibliothèque, jamais une autre erreur. Le jour ne
recule jamais, un destinataire ne lit qu'une lettre qui l'a rejoint, jamais une lettre retenue ou perdue, un texte
chiffré tant qu'il ne l'a pas résolu, et un auteur n'apprend jamais que sa lettre a été retenue ou perdue.
`composer fuzz` la lance à partir du corpus sous `tests/Fuzz/corpus`.
