<!-- phil-dev source-sha256=7c5ae9af40c796caa99b89c07cf6860c549ca5063cdaae31f13bed8d19743092 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-charge
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-charge');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->term('action.sneak')->names->in('en');                // "Sneak"
$system->dice('pool-2')->notation;                             // "2d6kh1"
$system->difficulty('outcome')->band('partial')?->number;      // 4, the lowest result of a partial success
$system->difficulty('consequence-rating')->number('high');     // 3
$system->difficulty('clock')->number('sizes');                 // [4, 6, 8]
```

Une réserve garde son dé le plus haut ; sans dé, on en lance deux et on garde le plus bas. `pool-4` est la plus grande
réserve d'un personnage débutant : deux points d'action et deux dés bonus. Une réserve plus grande s'écrit de la même
façon, `5d6kh1`. Un deuxième 6 est un succès critique, jamais avec `pool-0` : `critical-sixes` donne ce nombre, que
l'application compte parmi les dés lancés.

## Montrer les fiches

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

Le matériel est sous CC BY 4.0, et ce qui vient de Blades in the Dark sous CC BY 3.0 : il peut être utilisé, adapté et
partagé sur tout support, œuvres commerciales comprises, tant que les deux crédits, les licences et la mention des
modifications l'accompagnent, et que rien ne laisse croire à une approbation de leurs auteurs.

## Tester le code qui le lit

Un test lit le paquet depuis son dossier, sans la liste de Composer :

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-charge' => 'vendor/tilttek/rpg-data-charge',
])->load('tilttek/rpg-data-charge');
```
