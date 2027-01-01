<!-- phil-dev source-sha256=261d480470ea3e5ae77c678557a1e6fa59df247d3fcfab2efdf02e2d30f08137 -->
# La surcouche

```twig
{{ dice_tower('table:7', {'member:42': 'Aelis', 'member:43': 'Brom'}) }}
{{ dice_tower(table, names, title: 'The tower', announce: false) }}
```

`dice_tower(table, names, title, announce, texts)` dessine la tour d'une table pour un spectateur que le `TableAccess`
de l'application autorise, et rien pour un autre. La table est une `ResourceReference` ou sa chaîne. Les noms sont ceux
des lanceurs que la page peut montrer, par référence : ils n'atteignent que la page du spectateur. Le titre remplace
celui qui est traduit. Avec `announce` à faux, la liste n'est pas une région dynamique : une interface de dés accessible
sur la même page annonce plutôt les jets.

Dessiner la surcouche donne au spectateur l'abonnement au sujet de la table, dans le témoin d'autorisation de la
réponse.

## Ce qu'elle dessine

Une carte du kit UX, son titre, et les dernières entrées de la tour sous forme de liste ordonnée — une région `log`
que les lecteurs d'écran lisent à mesure qu'elle grandit, sauf si `announce` est faux. Chaque entrée donne le nom du
lanceur quand la page le connaît, l'expression de chaque instruction avec son total ou ce qu'elle a donné, et chaque
dé : la face d'un dé personnalisé par son libellé, les mots que dit un lecteur d'écran, et un dé qui n'a pas compté
suivi de « not counted » dans la langue de la page, pas seulement d'un style. Une tour vide le dit, et une ligne
d'état dit quand la connexion est perdue, ou quand les jets en direct sont arrêtés.

Dans un groupe, `{4d6, 3d8}kh1`, chaque expression est montrée par son numéro, avec sa somme et ses dés : « groupe 1 :
14 [5, 4, 3, 2]; groupe 2 : 9 [4, 3, 2] (non compté) ». Un jet de plus de 500 dés dit que certains ne sont pas listés.

Les libellés des faces sont traduits dans un jet en direct sans qu'on les nomme. Les mots d'une liste, `2L[coin,gem]`,
ne sont pas connus d'avance : nommez-les, `texts: ['coin', 'gem']`. Un mot non nommé reste tel quel jusqu'au
rechargement de la page.

Les classes sont des crochets pour la feuille de style de l'application :

| Classe | Élément |
|---|---|
| `tilttek-dice-tower` | La carte |
| `tilttek-dice-tower__entries` | La liste |
| `tilttek-dice-tower__entry` | Une entrée, avec son `data-position` |
| `tilttek-dice-tower__roller` | Le nom du lanceur |
| `tilttek-dice-tower__result` | Une instruction |
| `tilttek-dice-tower__dice`, `tilttek-dice-tower__die`, `is-dropped` | Les dés, un dé, un dé qui n'a pas compté |
| `tilttek-dice-tower__group`, `is-dropped` | Une expression d'un groupe, une qui n'a pas compté |
| `tilttek-dice-tower__partial` | Les mots d'un détail qui ne liste pas tous les dés |
| `tilttek-dice-tower__empty`, `tilttek-dice-tower__status` | La tour vide, l'état de la connexion |

## Le contrôleur Stimulus

Le contrôleur `tilttek--dice-tower-bundle--tower` s'abonne au sujet de la table, avec le témoin du spectateur, et ajoute
chaque nouvelle entrée une seule fois et dans l'ordre. Quand l'abonnement s'ouvre — la première fois, et chaque fois
qu'il revient — il lit les entrées qui suivent la dernière position qu'il montre depuis la route des entrées
manquées, page après page tant que la réponse dit `more`, en retenant les entrées en direct jusqu'à ce qu'elles soient
lues ; puis il les ajoute toutes, sans doublons. Il garde les 200 dernières entrées sur la page.

Une lecture qui échoue est reprise après une seconde, puis deux fois plus tard chaque fois, jusqu'à 30 secondes ; les
entrées en direct attendent, pour qu'aucune ne soit montrée avant celles qui manquent. La ligne d'état dit la connexion
perdue jusqu'à ce que les entrées manquées soient lues.

La même route donne l'adresse du sujet courant de la table. Le contrôleur s'y abonne de nouveau quand il est averti que
le sujet a été renouvelé, ou quand l'adresse lue n'est pas celle de son abonnement, l'avis s'étant perdu. Un spectateur
que la route refuse, par 401 ou 403, n'écoute plus, et la ligne d'état le dit.

Un hub qui refuse la connexion — son témoin, valide une heure par défaut, a expiré — est rejoint après une seconde, puis
deux fois plus tard chaque fois, jusqu'à 30 secondes : la lecture faite avant donne un témoin neuf.

| Valeur | Ce qu'elle contient |
|---|---|
| `hub` | L'URL où s'abonner ; aucune sans hub |
| `entries-url` | La route des entrées manquées ; aucune sans la route |
| `last` | La dernière position que la page montre |
| `faces` | Les libellés des faces des dés personnalisés, par dé et par face |
| `texts` | Les textes traduits, par le texte que donne un jet |
| `names` | Les noms des lanceurs, par référence |
| `dropped`, `offline` | Les mots d'un dé qui n'a pas compté, et d'une connexion perdue |
| `group`, `partial` | Les mots d'un groupe, avec `%number%` et `%total%`, et d'un détail qui ne liste pas tous les dés |
| `stopped` | Les mots d'une tour qui n'écoute plus ; la personne doit recharger la page |
| `limit` | Combien d'entrées la page garde, 200 par défaut |

## Son événement

Chaque nouvelle entrée est émise sur l'élément sous le nom `tilttek--dice-tower-bundle--tower:drop`, qui remonte jusqu'à
la fenêtre, avec :

| Détail | Ce qu'il contient |
|---|---|
| `entry` | L'entrée, telle que le hub l'a poussée |
| `view` | Ce que la surcouche en montre : le nom, et chaque instruction avec ses dés par libellé |
| `text` | L'entrée en une phrase : `Aelis: 2d6+1 = 8 (4, 3)` |

Une interface de dés accessible l'annonce, une table de sons joue un son, un compteur compte :

```html
<div data-action="tilttek--dice-tower-bundle--tower:drop@window->my-listener#handle"></div>
```
