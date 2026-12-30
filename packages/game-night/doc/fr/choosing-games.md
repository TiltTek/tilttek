<!-- phil-dev source-sha256=b0f8f198edb5ee14792089738c6c8084afd2198c384ed641f0268211e7c5a0b7 -->
# Choisir des jeux

`Choice\GameChooser` suggère des jeux pour une table, parmi les jeux que les membres peuvent apporter et ceux que le
club ou la boutique conserve.

## Les critères

`Choice\Criteria` contient ce pour quoi un jeu est choisi :

| Valeur | Ce que c'est | Bornes |
|---|---|---|
| `players` | Les joueurs, invités compris | 1 à 1500 |
| `minutes` | Les minutes disponibles | 1 à 1440 |
| `owners` | Les membres dont les jeux peuvent être apportés | 1500 au plus, chacun une seule fois |
| `library` | Les jeux du catalogue que le club ou la boutique conserve | 500 au plus, chacun une seule fois |
| `limit` | Le plus grand nombre de suggestions à donner | 1 à 50, 10 par défaut |

`Criteria::forTable()` prend les places occupées à une table, ou ses sièges tant que personne n'y est assis, les
minutes de la soirée, et les membres confirmés qui y sont assis. `Criteria::forNight()` prend les places confirmées de
toute la soirée, ses minutes et ses membres confirmés.

## Les étagères

Les jeux des membres sont lus par `Contract\ShelfReader`, 1000 au plus : la bibliothèque ne lit jamais autrement la
collection d'un membre. Un jeu que possède un membre non nommé dans les critères est écarté. Le lecteur ne donne que
les jeux des étagères que leur membre montre aux autres membres : une suggestion nomme ses propriétaires.

## Quels jeux sont suggérés

Un jeu est suggéré quand le catalogue le contient et ne le cache pas, que son éditeur indique des nombres de joueurs qui
comprennent les joueurs, et qu'il se termine dans les minutes disponibles : la plus longue durée de jeu que l'éditeur
indique est au plus égale aux minutes disponibles. Un jeu dont le catalogue ne connaît pas la durée est suggéré après
ceux dont la durée est connue.

## L'ordre

Les suggestions viennent dans cet ordre :

1. les jeux que les membres du catalogue ont votés les meilleurs pour ce nombre de joueurs, puis recommandés, puis sans
   vote, puis non recommandés ;
2. parmi eux, les jeux dont la durée de jeu est connue ;
3. puis les jeux que le plus de gens peuvent apporter : leurs propriétaires, et le club ou la boutique quand il les
   conserve ;
4. puis par nom, puis par identifiant.

## Quand la fin ne bouge pas

La salle ferme, le dernier autobus part : `GameChooser::suggestInTime()` donne les mêmes jeux en deux listes, et un jeu
dont personne ne connaît la durée ne passe jamais pour un jeu qui entre dans le temps :

```php
$left = $night->minutesLeft($clock->now()) - 15; // 15 minutes to set up and tidy up

if ($left > 0) {
    $suggestions = $chooser->suggestInTime(Criteria::forTable($night, 'table-a', minutes: $left));
    $suggestions->inTime;          // end within the minutes, by the longest time of their publisher
    $suggestions->unknownPlaytime; // for the host to judge
}
```

`GameNight::minutesLeft()` compte depuis le début tant que la soirée n'a pas commencé, puis depuis maintenant, jusqu'à
0. `minutes`, sur `Criteria::forNight()` et `forTable()`, remplace les minutes de toute la soirée ; le temps
d'installer, d'expliquer et de ranger est à vous de l'enlever, car un éditeur le compte rarement. Chaque liste tient
jusqu'à `limit` jeux, dans l'ordre ci-dessus. À l'écran, donnez un titre à chaque liste, et dites en mots que la durée
n'est pas connue.

## Les votes sur lesquels repose une suggestion

Un choix issu d'un vote se classe comme un choix issu de cinquante. Chaque `Choice\Suggestion` porte ce sur quoi elle
repose, à afficher à côté d'elle :

| Valeur | Ce que c'est |
|---|---|
| `choice` | Le choix que la plupart des membres du catalogue ont donné pour ce nombre de joueurs, ou `null` |
| `choiceVotes` | Combien de membres ont donné l'un des trois choix pour ce nombre |
| `averageRating` | La note moyenne de ce nombre de joueurs, en centièmes, ou `null` |
| `ratingVotes` | Combien de membres l'ont notée |

## BoardGameGeek

Une suggestion conserve l'identifiant du jeu sur BoardGameGeek et construit le lien vers sa page, par
`boardGameGeekLink()` ; rien d'autre de BoardGameGeek n'est lu ni conservé.
