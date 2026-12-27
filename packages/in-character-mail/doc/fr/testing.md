<!-- phil-dev source-sha256=d0411b39142480453337b18af6387371a8e3bcbde8426e16d7805891b61a2024 -->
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
chiffré tant qu'il ne l'a pas résolu, un auteur n'apprend jamais que sa lettre a été retenue ou perdue, et seule une
lettre qui a rejoint un personnage du meneur attend sa réponse. `composer fuzz` la lance à partir du corpus sous
`tests/Fuzz/corpus`.
