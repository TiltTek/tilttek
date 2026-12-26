<!-- phil-dev source-sha256=b80558a292d01c463c586686233c796da1e3e64b82d33492f9458b65197f8967 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-24xx
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-24xx');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->term('skill.hacking')->names->in('en');           // "Hacking"
$system->dice('skill-d8-helped')->notation;                // "{1d8, 1d6}kh1"
$system->difficulty('outcome')->band('setback')?->number;   // 3, the lowest result of a setback
$system->difficulty('credits')->number('hardsuit');         // 3
```

Le nombre d'un palier est le plus petit résultat qui l'atteint : un résultat de 4 est un `setback`.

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
    'tilttek/rpg-data-24xx' => 'vendor/tilttek/rpg-data-24xx',
])->load('tilttek/rpg-data-24xx');
```
