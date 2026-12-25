<!-- phil-dev source-sha256=c510f44f15ec8d494967c682590256c0137ca35f4ba0e0d3b1d8468b89edbf3d -->
# Le butin de l'activité

Une activité des membres peut faire tomber un objet, comme les tâches d'un suivi d'habitudes font tomber des œufs et des
potions : chaque règle donne la chance, publiée en dix-millièmes, qu'une activité de certains verbes fasse tomber un
objet, tiré selon la rareté parmi les objets de certains ensembles avec les poids du catalogue ou ceux de la règle. Un
membre reçoit au plus un nombre d'objets par jour — le plafond —, et quiconque peut vérifier les tirages une fois que le
site révèle son sel.

```php
$loot = new ActivityLoot($collections, $drops, [
    new LootRule('quest.completed', 2_500, ['crew']),  // une chance sur quatre
    new LootRule('forum.*', 100),                     // une sur cent, parmi tous les objets
], dailyCap: 3, salt: $secret, timezone: new DateTimeZone('America/Toronto'));
$projection = new LootProjection($loot); // à remettre au Projector de tilttek/activity
```

La première règle dont le motif de verbe correspond à une activité est la sienne. `rules()`,
`LootRule::probability()` et `odds(rule)` donnent ce qu'un site publie : la chance qu'un objet tombe, puis les chances
de chaque objet.

## Le tirage

Le tirage d'une activité ne dépend que de sa clé et du sel : `Xoshiro256StarStar` amorcé par le HMAC-SHA256 de la clé
de l'activité sous le sel, puis un nombre de 1 à 10 000, qui fait tomber un objet quand il vaut au plus la chance, puis
l'objet, comme le tire `Odds::draw()`. La même activité rejouée tire la même chose, et une activité qui ne fait rien
tomber tire de nouveau le même rien : seuls les objets tombés sont gardés, dans un `LootStore`, un par activité.

Le site publie `commitment()`, le SHA-256 du sel, avant de s'en servir, et révèle le sel quand il le change — à la fin
d'une saison, par exemple —. `verify(drop, salt)` vérifie alors que le germe d'un objet tombé est celui du sel et que la
règle de son verbe, telle qu'elle est maintenant, fait tomber son objet à partir de ce germe ; sans sel, la
vérification se fait avec celui du site.

Ne révélez qu'un sel tiré au hasard pour le butin et qui ne sert à rien d'autre, un nouveau à chaque saison : jamais un
sel qui contient un secret de l'application, que la révélation publierait.

## Le plafond et la projection

Le plafond compte les objets tombés pour un membre le jour où tombe l'activité, dans le fuseau horaire du butin ; une
activité au-delà ne fait rien tomber et ne garde rien. `roll(activity)` donne l'objet sous une clé dérivée de celle de
l'activité et renvoie le `LootDrop`, avec `Source::Loot` ; la même activité tirée de nouveau renvoie l'objet qu'elle a
fait tomber, et celle qui perd la course pour son activité contre un autre processus renvoie celui du gagnant.

`LootProjection` tire sur les verbes des règles. L'annulation d'une activité reprend son objet si le membre l'a encore
et ne l'a jamais échangé ; l'objet tombé compte encore pour le plafond de son jour. Avant une reconstruction, les objets
tombés de la période sont oubliés, avec les exemplaires qu'ils ont donnés et qui n'ont jamais changé de mains, puis
tirés de nouveau, aux mêmes tirages. Un objet tombé dont l'exemplaire a été échangé reste celui qui a été donné, même si
le catalogue ou les règles ont changé depuis.
