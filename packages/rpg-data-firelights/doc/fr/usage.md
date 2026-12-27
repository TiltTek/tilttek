<!-- phil-dev source-sha256=03e8dc63c2c90837647fd1a9024963a6253829a6697e72a07b866f52672df1a7 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-firelights
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-firelights');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->term('curse.talon')->names->in('en');          // "Talon"
$system->dice('action')->notation;                      // "2d6"
$system->difficulty('curse')->number('talon');          // 13
$system->difficulty('approaches')->number('starting');  // [2, 1, 0]
```

Un score se compare à deux cartes tirées, pas à un nombre fixe : `cards` donne la valeur des figures et de l'as.

## Montrer les fiches

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

Le matériel est sous CC BY 4.0 : il peut être utilisé, adapté et partagé sur tout support, œuvres commerciales
comprises, tant que l'attribution, la licence et la mention des modifications l'accompagnent, et que rien ne laisse
croire à une approbation de son auteur.

## Tester le code qui le lit

Un test lit le paquet depuis son dossier, sans la liste de Composer :

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-firelights' => 'vendor/tilttek/rpg-data-firelights',
])->load('tilttek/rpg-data-firelights');
```
