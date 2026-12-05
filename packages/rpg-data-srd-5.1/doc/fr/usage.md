<!-- phil-dev source-sha256=2b91b53aee8e64c1ac9ff43bb27f02c277f8d50ed1472e2e6cb8f9db745d4290 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-srd-5.1
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-srd-5.1');        // the system "srd-5.1" alone
$systems = $packages->systems();             // every data package installed, by the key of its system
```

`InstalledDataPackages` lit le paquet avec le lecteur strict de `tilttek/rpg-systems` : un document modifié après
l'écriture du manifeste, un manifeste qui nomme un autre paquet ou un autre système est refusé par une
`InvalidDocument`. Le paquet est relu à chaque appel ; une application qui le charge à chaque démarrage garde dans son
cache les `Systems` qu'elle a lus.

## Montrer les fiches

Chaque fiche porte la source du paquet, sa licence et la mention d'attribution que la licence demande. Une page qui
montre des fiches affiche cette mention, que `AttributionRenderer` donne pour les fiches qu'elle montre :

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);          // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);  // the text of ATTRIBUTION.txt
```

Le matériel est sous CC BY 4.0 : il peut être partagé et adapté, à toute fin, tant que l'attribution l'accompagne et
qu'une adaptation dit qu'il a été modifié. Le README dit comment ce paquet a adapté le fichier de l'éditeur.

## Tester le code qui le lit

Un test lit le paquet depuis son dossier, sans la liste de Composer :

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-srd-5.1' => 'vendor/tilttek/rpg-data-srd-5.1',
])->load('tilttek/rpg-data-srd-5.1');
```

Les tests du paquet, sous `tests/`, le chargent ainsi et vérifient ses fiches, son manifeste, le fichier de l'éditeur
qu'il nomme et l'attribution de `ATTRIBUTION.txt`, de `LICENSE` et du README :

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```
