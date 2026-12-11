<!-- phil-dev source-sha256=30c6c2299da0a8dec6e2c16f32e4e86bd47449e4b6354c074836d12218cefc1f -->
# La collection

## Les entrées

Une `Miniature` est faite des figurines qu'un membre a achetées ensemble : une boîte, un blister, une seule figurine.
Elle garde son propriétaire, son nom, combien de figurines elle compte (de 1 à 1 000), le jour de l'achat et, si le
propriétaire le dit, sa provenance ou qui l'a donnée.

```php
$tracker->add(new Miniature('box-1', 'member-ana', 'Skeleton warriors', 20, new DateTimeImmutable('2026-11-20'), source: 'The game shop'));
```

Ses figurines commencent sur leur grappe. Une boîte achetée déjà montée ou peinte commence là où elle en est :

```php
new Miniature('box-2', 'member-ana', 'Painted dragon', 1, $bought, new Progress(['painted' => 1]));
```

`remove()` oublie une entrée vendue, donnée ou à ne plus jamais compter, avec ses photos et son historique.

## Les étapes

`Stage` donne les cinq étapes dans l'ordre où un amateur les franchit : `Unassembled` (en grappe), `Assembled`
(montée), `Primed` (sous-couchée), `Painted` (peinte), `Based` (soclée). Une figurine compte comme peinte à partir de
`Painted`, son socle fini ou non.

`move()` fait passer des figurines d'une entrée d'une étape à une autre, un jour donné : en avant, plusieurs étapes
d'un coup, ou en arrière, une figurine décapée par exemple. La somme des figurines à chaque étape est toujours celle de
l'entrée ; un passage de plus de figurines qu'il n'en reste à une étape est refusé, et rien n'est gardé.

```php
$tracker->move('box-1', Stage::Unassembled, Stage::Primed, 10, $today, 'member-ana');
```

## Le progrès

`Progress` compte les figurines à chaque étape, d'une entrée (`Miniature::$progress`) ou d'une collection
(`MinisTracker::progress()`). Il lit la pile comme le chemin déjà fait :

- `percentPainted()` : la part des figurines peintes, arrondie vers le bas, pour que 100 veuille dire toutes ;
- `percentDone()` : la part du travail fait, où chaque figurine compte les étapes franchies sur les quatre qui vont de
  sa grappe à son socle. Vingt figurines, dix sous-couchées et quatre peintes : (10 × 2 + 4 × 3) / (20 × 4), 40 %.

## L'historique

Chaque passage est gardé comme un `StageChange`. `history()` donne les passages du propriétaire d'un instant
à un autre, le second exclu ; `reached()` compte les figurines amenées à une étape ou au-delà dans ce temps,
moins celles ramenées en deçà — les figurines peintes ce mois-ci, pour `Stage::Painted`. L'historique n'est
qu'au propriétaire, même d'une entrée partagée.

## Les photos

Une `Photo` montre une entrée à une étape. La bibliothèque garde où l'application a rangé l'image — une clé de son
stockage ou une adresse, jusqu'à 2 048 octets —, jamais l'image, et qui l'a prise, pour qu'une photo partagée dise
toujours de qui est le travail. Une entrée a 50 photos au plus.

## L'armée et les recettes

`link()` nomme l'armée de tilttek/wargame-army d'une entrée et ses recettes de tilttek/paint-recipes, jusqu'à 20, par
leurs identifiants ; `null` et une liste vide les détachent. La bibliothèque ne copie rien d'une liste d'armée ni d'un
catalogue sous licence : l'application lit l'armée et les recettes dans leurs propres paquets.

## Qui voit quoi

Une collection appartient à son propriétaire. Lui seul fait passer, relie, partage ou retire une entrée et ajoute ou
retire ses photos. Un autre membre ne voit une entrée et ses photos qu'une fois que `share()` les a montrées ; pour
lui, une entrée non partagée n'existe pas, et `MiniatureNotFound` le dit. Le `progress()` d'un autre membre ne compte
que ce qu'il a partagé. Rien dans la bibliothèque ne classe les membres les uns contre les autres.
