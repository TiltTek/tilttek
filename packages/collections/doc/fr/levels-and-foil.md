<!-- phil-dev source-sha256=26e054a83f2dcce9b21c7698055af0e7d578e5fb1983155741c232ae83650e93 -->
# Niveaux et exemplaires brillants

## Ensembles refaits à niveaux

Un ensemble peut déclarer des niveaux, cinq au plus, comme les badges d'un jeu sur Steam : une fois qu'un membre en
possède chaque objet, il peut céder un exemplaire de chacun pour atteindre le niveau 1, puis réunir l'ensemble de
nouveau pour le niveau 2, et ainsi de suite. Céder les exemplaires est toujours la décision du membre : le site le
propose, il ne le fait jamais de lui-même.

```php
new ItemSet('crew', Texts::of('The crew'), levels: [
    new SetLevel(1, [new Reward('points', 'xp', 10)]),
    new SetLevel(2),
    new SetLevel(3, [new Reward('badge', 'crew-veteran')]),
], version: 1);
```

Dans un catalogue lu à partir de valeurs simples, `levels` est une liste des récompenses de chaque niveau, à partir du
niveau 1 : `levels: [[{kind: points, code: xp, amount: 10}], [], [{kind: badge, code: crew-veteran}]]`. Un ensemble
refait à niveaux a un code d'au plus 52 octets.

Les niveaux sont gardés par `tilttek/sets`, le code que partagent les ensembles de badges et de collections.
`Level\SetLevels` définit chaque ensemble refait dans `tilttek/sets` sous son code précédé de `collections.` —
`collections.crew` —, pour qu'il ne croise jamais un ensemble de badges, avec un palier par niveau, de `level-1` à
`level-5`, et aucune récompense propre : la première complétion de l'ensemble reste annoncée par le
`CollectionObserver`, avec les récompenses de l'ensemble.

```php
$levels = new SetLevels($collections, $sets); // $sets : un Tilttek\Sets\Sets
$levels->define();                            // une fois le catalogue changé ; un ensemble changé prend une nouvelle version
$levels->level($member, 'crew');              // 0 avant le premier niveau
$levels->redo($member, 'crew', 1);            // cède un exemplaire de chaque objet, consigne le niveau 1
```

`redo(member, set, level)` cède un exemplaire ordinaire avant un brillant, le plus ancien d'abord, et consigne le
niveau, dont l'événement `TierReached` de `tilttek/sets` porte les récompenses ; l'application les donne dans son
gestionnaire, comme pour les badges. Redemander un niveau atteint ne cède rien. Un niveau qui n'est pas le suivant, un
ensemble sans niveaux ou un membre à qui il manque un objet est refusé par `CollectionRefused`, avant qu'aucun
exemplaire soit cédé. Lancez-le dans une transaction du stockage quand le membre peut refaire le même ensemble deux
fois au même moment : chaque exemplaire est vérifié avant qu'aucun soit retiré, mais deux appels simultanés pourraient
chacun retirer un exemplaire.

La version de l'ensemble, `version` dans le catalogue, est celle que garde `tilttek/sets` : un ensemble dont les objets
ou les niveaux changent en prend une nouvelle, sinon `define()` lève `DefinitionConflict`.

## Exemplaires brillants

Un exemplaire peut être brillant : une variante rare de son objet qui compte comme l'objet partout — l'album,
l'ensemble, un échange — et aussi pour l'ensemble brillant, complété une fois que le membre possède un exemplaire
brillant de chaque objet. L'ensemble brillant est annoncé à part par l'observateur, `SetCompleted::rewards()` donnant
les `foilRewards` que l'ensemble déclare (`foil_rewards` dans le catalogue).

Un paquet publie la chance, en dix-millièmes, que chaque exemplaire qu'il donne soit brillant : `foil_chance: 100`
vaut une chance sur cent, et `Packs::foilChance(pack)` la donne de 0 à 1. Que chaque exemplaire soit brillant est tiré
des mêmes germes que les objets, dans un flux à part — `Xoshiro256StarStar` amorcé par le HMAC-SHA256, sous le germe,
du germe du client, d'un saut de ligne, de la clé, d'un saut de ligne et de `foil` — : les objets que tire une
ouverture ne dépendent jamais de la chance d'un brillant, et `Packs::foils(opening)` rejoue les brillants d'une
ouverture.

Une application donne elle-même un exemplaire brillant par `grant(..., foil: true)`. L'album compte les exemplaires
brillants de chaque objet dans `Holding::$foils`, et `SetProgress::$foilCompletedOnce` dit si l'ensemble brillant a été
complété.
