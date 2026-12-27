<!-- phil-dev source-sha256=368a582f51fd5db83406b5d001f99a8ccdb8bcc21c10b6154b1b6f5c86603ff1 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-dungeon-world
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-dungeon-world');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->term('monster.ankheg')->names->in('en');          // "Ankheg"
$system->dice('damage-fighter')->notation;                 // "1d10"
$system->difficulty('move')->band('partial')?->number;     // 7
$system->difficulty('modifier')->band('plus-2')?->number;  // 16
```

Le nombre d'un palier est le plus petit résultat qui l'atteint : une action de 7 à 9 est une réussite avec compromis
ou coût.

## Montrer les fiches

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

Le matériel est sous CC BY 3.0 : il peut être utilisé, adapté et partagé sur tout support, œuvres commerciales
comprises, tant que l'attribution, la licence et la mention des modifications l'accompagnent, et que rien ne laisse
croire à une approbation de son auteur.

## Tester le code qui le lit

Un test lit le paquet depuis son dossier, sans la liste de Composer :

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-dungeon-world' => 'vendor/tilttek/rpg-data-dungeon-world',
])->load('tilttek/rpg-data-dungeon-world');
```
