<!-- phil-dev source-sha256=456804632fbd0a02367b32248695f5186a44c52d48677e7ac97d26bb40adfe98 -->
# Utilisation

## Charger le système

```shell
composer require tilttek/rpg-data-pf2e
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-pf2e');        // the system "pf2e" alone
$systems = $packages->systems();                           // every data package installed, by the key of its system
```

`InstalledDataPackages` lit le paquet avec le lecteur strict de `tilttek/rpg-systems` : un document modifié après
l'écriture du manifeste, un manifeste qui nomme un autre paquet ou un autre système est refusé par une
`InvalidDocument`. Le paquet est relu à chaque appel ; une application qui le charge à chaque démarrage garde dans son
cache les `Systems` qu'elle a lus.

## Lire les nombres

```php
$simple = $system->difficulty('simple');                    // method "check"
$simple->bands[1]->number;                                  // 15, the simple DC "trained"

$level = $system->difficulty('level');                      // method "level-dc"
$dc = $level->number('levels', 5);                          // 20, the DC of a level 5 task
// each band's number is the adjustment of its difficulty: "hard" is +2

$encounter = $system->difficulty('encounter');              // method "level"
$encounter->number('party-size');                           // 4
$encounter->number('budgets', 'severe');                    // 120, the XP budget of a party of four
$encounter->number('adjustments', 'severe');                // 30, for each character more or less
$encounter->number('costs', '2');                           // 80, a creature two levels above the party's

$system->dice('fortune')->notation;                         // "2d20kh1"
$system->variant('free-archetype')->names->in('en');        // "Free Archetype"
```

Les coûts sont indexés par le niveau de la créature moins celui du groupe, de `-4` à `4`, en textes.

## Montrer les fiches

Chaque fiche porte la source du paquet, sa licence et la notice ORC. Une page qui montre des fiches affiche cette
notice, que `AttributionRenderer` donne pour les fiches qu'elle montre :

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

Le matériel est sous l'ORC License : il peut être utilisé, adapté et partagé sur tout support, tant que la notice ORC et
l'attribution l'accompagnent, que rien ne laisse croire à une approbation du concédant, et que les règles et les nombres
qu'une adaptation ajoute sont offerts sous la même licence. Une œuvre qui utilise ces fiches dit aussi comment elle
souhaite être créditée et lesquels de ses éléments sont du Reserved Material ; le README de ce paquet montre ces notices.

## Tester le code qui le lit

Un test lit le paquet depuis son dossier, sans la liste de Composer :

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-pf2e' => 'vendor/tilttek/rpg-data-pf2e',
])->load('tilttek/rpg-data-pf2e');
```

Les tests du paquet, sous `tests/`, le chargent ainsi et vérifient ses fiches, son manifeste et les notices de
`ATTRIBUTION.txt`, de `LICENSE` et du README :

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```
