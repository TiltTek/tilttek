<!-- phil-dev source-sha256=378e92a445dad2c9076d72d5f3f3d12f0cdd52a24d24d163ec395f34a7ab7473 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-basic-roleplaying
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-basic-roleplaying');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

Un document modifié après l'écriture du manifeste est refusé par une `InvalidDocument`. Le paquet est relu à chaque
appel : une application qui le charge à chaque démarrage garde dans son cache les `Systems` qu'elle a lus.

## Lire les fiches

```php
$system->term('skill.climb')->names->in('en');                      // "Climb"
$system->dice('size-and-intelligence')->notation;                   // "2d6+6"
$system->difficulty('skill-base-chance')->number('climb');          // 40
$system->difficulty('damage-modifier')->band('plus-1d4')?->number;  // 25
```

Un jet de 1d100 inférieur ou égal à la valeur réussit. Une base qui dépend d'une caractéristique, comme DEX×2 pour
Dodge, est dans la description de la compétence, pas dans `skill-base-chance`.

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
    'tilttek/rpg-data-basic-roleplaying' => 'vendor/tilttek/rpg-data-basic-roleplaying',
])->load('tilttek/rpg-data-basic-roleplaying');
```
