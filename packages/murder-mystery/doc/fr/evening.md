<!-- phil-dev source-sha256=d0c5b3f98c316631ba023d197a333455947fea8d8572d0e075765caaf83b7980 -->
# La soirée

## Le scénario

Un `Mystery` contient le scénario d'une soirée, vérifié comme un tout à sa construction :

| Partie | Ce qu'elle contient | Bornes |
|---|---|---|
| Tours | Combien de fois l'hôte ouvre la partie suivante des livrets. | 1 à 10 |
| `Character` | Un nom, une présentation que lisent tous les invités, un livret d'une partie par tour — une partie vide quand un tour n'apporte rien de neuf — et si la soirée peut commencer sans lui. | 2 à 50 ; nom 200 octets, présentation 2 000, une partie 20 000 |
| `Clue` | Un texte, le tour qui le remet ou aucun quand c'est l'hôte, et le personnage dont seul le joueur le reçoit ou aucun pour tous les invités. | 200 ; texte 2 000 octets |
| Armes, mobiles | Ce qu'un invité peut nommer, un libellé par identifiant. | 50 chacun ; libellé 200 octets |
| `Accusation` | La solution : le coupable, et l'arme et le mobile quand le scénario les demande. | |
| `HostGuide` | Une ouverture à lire à voix haute, et ce qu'il faut à l'hôte pour mener chaque tour. | ouverture et chaque tour 5 000 octets |

Un personnage n'a pas de genre selon lequel le distribuer : chaque invité choisit le rôle qu'il veut. Les textes
acceptent les sauts de ligne, jamais d'autres caractères de contrôle.

```php
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Character;
use Tilttek\MurderMystery\Clue;
use Tilttek\MurderMystery\HostGuide;
use Tilttek\MurderMystery\Mystery;

$manor = new Mystery('manor', 'Death at the Manor', 3, [
    new Character('butler', 'Mr. Graves', 'Has served the family for forty years.', ['You polished the silver.', '', 'You saw the cook in the garden.']),
    new Character('cook', 'Mrs. Pike', 'Rules the kitchen.', ['You were in the kitchen.', 'You hid the rope.', 'You did it.']),
    new Character('heir', 'Lady Ada', 'Back from abroad.', ['You arrived late.'], optional: true),
], new Accusation('cook', 'rope', 'revenge'),
    weapons: ['candlestick' => 'A silver candlestick', 'rope' => 'A length of rope'],
    motives: ['greed' => 'Greed', 'revenge' => 'Revenge'],
    clues: [
        new Clue('will', 'The will leaves everything to the heir.', round: 1),
        new Clue('note', 'A note in the butler\'s pocket.', round: 2, character: 'butler'),
        new Clue('footprint', 'A muddy footprint by the door.'),
    ],
    guide: new HostGuide('Good evening, and welcome to the manor.', [
        'Serve the starters. Move on once everyone has introduced their character.',
        'Lord Ashby is found dead as the round opens. Hand out the footprint if the talk dies down.',
    ]),
);
```

Le scénario appartient à l'hôte : `MurderMystery::mystery()` le donne au complet, solution comprise, et l'application ne
le montre qu'à l'hôte.

### Le guide de l'hôte

`MurderMystery::guide()` donne à l'hôte l'ouverture et le guide de chaque tour : quand la victime meurt, quand remettre
un indice, quand passer au tour suivant. `HostGuide::round()` lit un seul tour, vide quand le guide n'en dit rien.

Le guide ne contient ni la solution, ni les livrets, ni les indices : imprimé ou exporté seul, il peut rester sur la
table. La bibliothèque ne lit pas ses textes : c'est à qui écrit le scénario de n'y pas nommer le coupable.

## La distribution des rôles

`plan()` garde une nouvelle `Party` d'un mystère, avec son hôte et les rôles déjà distribués. L'hôte ne joue aucun
rôle : il connaît la solution. Jusqu'au premier tour, l'hôte donne un rôle à un invité avec `cast()`, lui en donne un
autre de la même façon, et reprend un rôle avec `uncast()` ; un autre invité ne peut pas jouer un personnage déjà joué.

`suggest()` lit les personnages que souhaite chaque invité, le plus souhaité d'abord, et propose un rôle à chaque invité
qui n'en a pas encore : les premiers souhaits d'abord, puis les deuxièmes, et ainsi de suite ; entre deux invités qui
souhaitent un personnage au même rang, celui qui est nommé le premier l'obtient. Elle n'écrit rien : l'hôte distribue
ce qu'il garde.

`roles()` dit à chaque invité qui joue quel personnage. `start()` ouvre le premier tour, une fois joué chaque personnage
que le scénario ne marque pas facultatif.

### Les retardataires et les remplacements

Entre le premier tour et le dénouement, la distribution ne change plus, sauf de deux façons :

- `castLate()` donne à un retardataire un personnage facultatif que personne ne joue ;
- `replace()` donne le rôle d'un invité parti à un nouveau venu, qui n'en joue encore aucun.

L'un comme l'autre lit le livret de son rôle aussi loin que la soirée l'a ouvert, et les indices qu'a reçus son
personnage, jamais ceux d'un autre. L'invité parti ne voit plus la soirée ; son accusation part avec lui, et le nouveau
venu fait la sienne. La bibliothèque ne retient pas qui est parti : un invité qui revient dans un autre rôle connaît
encore les secrets du premier, ce que l'hôte pèse avant de le lui donner.

## Les tours et les indices

`nextRound()` ouvre le tour suivant ; après le dernier, il ouvre les accusations. Un invité lit son livret avec
`booklet()` : sa présentation seule avant le premier tour, les parties jusqu'au tour atteint pendant les tours, toutes
les parties à partir des accusations. L'hôte lit le livret de n'importe quel invité, et imprime chaque livret au complet
avec `booklets()`.

`clues()` donne les indices remis jusqu'ici, dans l'ordre du scénario : ceux de chaque tour atteint, et ceux que l'hôte
a remis avec `handOut()`, entre le premier tour et le dénouement. Un invité reçoit les indices destinés à tous et ceux
de son propre personnage ; l'hôte les voit tous.

## Les accusations et le dénouement

Une fois tous les tours joués, chaque invité nomme le coupable avec `accuse()`, et l'arme et le mobile quand la solution
les demande ; le mystère refuse un nom qu'il ne contient pas. Une nouvelle accusation remplace la dernière de l'invité,
jusqu'à ce que l'hôte appelle `reveal()`. `accuse()` répond par l'accusation gardée, jamais par la soirée : l'invité
n'apprend rien des accusations des autres.

`reveal()` puis `result()` donnent un `Reveal` : la solution, et ce qu'a donné chaque accusation — juste quand elle
nomme le coupable et chaque partie que demande la solution, partielle quand elle ne nomme que le coupable, fausse sinon.
`rightGuests()` donne les invités qui avaient vu juste. Avant le dénouement, personne d'autre que l'hôte ne lit les
accusations, et personne ne lit la solution.

## Sur tilttek/puzzle-builder

`Accusation` est l'`AnswerCheck` puzzle-builder de la solution : `Accusation::guess()` écrit une accusation comme une
proposition, `culprit|weapon|motive`, et `check()` compare chaque partie en temps constant. `Mystery::$scenario` est un
scénario puzzle-builder dont la finale, `accusation`, ne s'ouvre que quand l'hôte l'ouvre ; les énigmes que le scénario
passe à `Mystery`, une lettre codée ou un coffret verrouillé, sont ses autres énigmes, jouées par le `PuzzleEngine` de
puzzle-builder avec ses indices et sa limite d'essais.

## Qui voit quoi

| Membre | Voit |
|---|---|
| L'hôte | Toute la soirée, chaque livret, chaque indice remis, le guide, les accusations ; joue chaque coup. |
| Un invité | L'étape, qui joue qui, son propre livret aussi loin qu'il est ouvert, les indices qu'il a reçus, le résultat après le dénouement ; accuse. |
| Tout autre membre | Rien : `PartyNotFound`, comme pour une soirée qui n'existe pas. |
