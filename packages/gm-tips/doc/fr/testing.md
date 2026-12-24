<!-- phil-dev source-sha256=40ceec595473f04be464c323f53bfa227bbe21fe7a332dc830a732bb65abcabc -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à la première refusée, lit l'ordre des conseils pour deux graines, et
vérifie que les conseils fournis en anglais et en français ont les mêmes identifiants, étiquettes, moments et sources.
Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## Tester du code qui montre des conseils

Construisez un petit `TipBook` à vous plutôt que de compter sur les conseils fournis, qui peuvent être réécrits. Donnez
une graine fixe : la même graine donne le même ordre. Un conseil qui partage plus d'étiquettes que les autres vient
d'abord, quelle que soit la graine.

## La cible de fuzz

`tests/Fuzz/situation.php` tire le moment et la limite du premier octet de son entrée, et une étiquette de chaque ligne
suivante : des conseils ou `InvalidTip`, jamais une autre erreur. Les conseils sont au plus aussi nombreux que la
limite, chacun une seule fois, chacun convenant au moment et partageant avec la situation exactement les étiquettes
qu'il rapporte, ceux qui en partagent plus d'abord. `composer fuzz` l'exécute à partir du corpus sous
`tests/Fuzz/corpus`.
