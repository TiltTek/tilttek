<!-- phil-dev source-sha256=7e1a5ee706ac713f47751693105ae5b4048505e01e55e1266e6204008f84bfa5 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-breathless
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-breathless');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->term('skill.bash')->names->in('en');              // "Bash"
$system->dice('grit')->notation;                           // "1d12"
$system->difficulty('loot')->band('item')?->number;        // 5, the lowest result that finds an Item
$system->difficulty('ratings')->number('ladder');          // [4, 6, 8, 10, 12]
```

Le nombre d'un palier est le plus petit résultat qui l'atteint : un Check de 4 est une réussite à effet réduit.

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
    'tilttek/rpg-data-breathless' => 'vendor/tilttek/rpg-data-breathless',
])->load('tilttek/rpg-data-breathless');
```
