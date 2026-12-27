<!-- phil-dev source-sha256=e06d9ea63ec1b41ec4ffa51e67f01cf81ff2d93058e9d8f944579411650980cf -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-boundless
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-boundless');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->attribute('willpower')->maximum;                   // 6
$system->dice('pool-p4')->notation;                         // "4d6>=5", the Hits of a Pool P4
$system->difficulty('position')->band('good')?->number;     // 4, the lowest face that is a Hit
$system->difficulty('enemy')->number('maximum', 'weak');    // 5 Hit Points
```

Le nombre d'un palier de `check` est le plus petit nombre de Hits qui l'atteint, et celui de `position` la plus petite
face qui est un Hit.

## Montrer les fiches

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

Le matériel est sous l'ORC License : il peut être utilisé, adapté et partagé sur tout support, tant que la notice ORC
et l'attribution l'accompagnent, que rien ne laisse croire à une approbation du concédant, et que les règles et les
nombres qu'une adaptation ajoute sont offerts sous la même licence. Une œuvre qui utilise ces fiches dit aussi comment
elle souhaite être créditée et lesquels de ses éléments sont du Reserved Material ; le README de ce paquet montre ces
notices.

## Tester le code qui le lit

Un test lit le paquet depuis son dossier, sans la liste de Composer :

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-boundless' => 'vendor/tilttek/rpg-data-boundless',
])->load('tilttek/rpg-data-boundless');
```
