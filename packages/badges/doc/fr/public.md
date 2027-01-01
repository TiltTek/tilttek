<!-- phil-dev source-sha256=6634a570b635c68388415cfd3774f7f2ccae8f7e4af44ce37b7b32d2db703e26 -->
# Le côté public : catalogue, détenteurs, amis

## Le catalogue public

`Gallery::catalog()` liste les badges publiés, sans aucun membre : il est visible sans compte par défaut. Un site le
ferme avec `new Gallery($badges, $earners, public: false)`, et `catalog()` lève alors `AccessDenied`. Un badge caché
est laissé de côté, son critère avec lui ; les brouillons et les badges archivés aussi.

## Ils l'ont aussi

`Gallery::alsoHeldBy()` nomme les membres qui détiennent un badge et le montrent, jamais un qui le garde privé, par
page :

```php
$gallery = new Gallery($badges, $earners);
$members = $gallery->alsoHeldBy('ten-games', limit: 20);
$next = $gallery->alsoHeldBy('ten-games', limit: 20, after: end($members));
```

Les membres viennent de `Contract\Earners`, ordonnés par référence ; un membre qui montre un badge retiré depuis est
laissé de côté. `Store\InMemoryProfileStore` l'implémente en mémoire ; une base de données répond par une seule requête
sur les badges montrés. Un brouillon ou un badge caché lève `UnknownBadge`, et un catalogue fermé
`AccessDenied`.

## Comparer avec un ami

`Comparisons::compare()` met côte à côte les badges de deux amis : ceux que les deux montrent, ceux que seul le membre
montre, et ceux que seul l'ami montre. Seuls les badges montrés se comparent, sans autre accord à demander. Le cercle
d'amis vient du site par `Contract\Friends` ; entre membres qui ne sont pas amis, `AccessDenied` est levée.

```php
$comparison = new Comparisons($badges, $friends)->compare($member, $friend);
$comparison->both;    // list<Badge>
$comparison->mine;
$comparison->theirs;
```
