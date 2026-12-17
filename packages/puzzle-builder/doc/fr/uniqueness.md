<!-- phil-dev source-sha256=052877fa0f2029777b3631a2bdd4aa6baac2795793da96553104853a68ddad95 -->
# Vérifier qu'une énigme n'a qu'une solution

Une énigme qui a une seconde solution que l'autrice n'a pas vue est résolue « de travers » par les joueurs qui la
trouvent. Deux vérifications aident la personne qui prépare un scénario avant la partie : un plateau à couvrir
exactement, comme un pavage, et les lettres distribuées à une équipe. Les deux tournent quand le scénario s'écrit, pas
pendant la partie.

## Un plateau à couvrir exactement

Un `Uniqueness\CoverProblem` contient les cases d'un plateau et chaque `Uniqueness\Placement` qu'une pièce peut
prendre : son identifiant, les cases qu'il couvre et sa sorte de pièce. Une solution couvre chaque case une fois,
jamais deux. Un pavage, une boîte de pentaminos, un sudoku ou un plan de table sont tous un tel plateau.

`Uniqueness\CoverSearch` cherche les solutions par l'algorithme X de Knuth — à chaque étape, la case qui a le moins de
placements restants, couverte par chacun d'eux à tour de rôle — et donne un `Uniqueness\CoverReport` :

| Champ | Sens |
|---|---|
| `outcome` | Un `Uniqueness\Outcome` : `Unique`, `Ambiguous`, `Impossible` ou `Undecided` |
| `solutions` | Les identifiants des placements de chaque solution trouvée, dans l'ordre du plateau |
| `complete` | Si toutes les possibilités ont été essayées |
| `steps` | Les étapes de la recherche |

Deux rangées de trois cases admettent trois pavages de dominos. Un domino horizontal sur les deux cases de gauche de la
rangée du haut, donné en indice, n'en laisse qu'un :

```php
use Tilttek\PuzzleBuilder\Uniqueness\CoverProblem;
use Tilttek\PuzzleBuilder\Uniqueness\CoverSearch;
use Tilttek\PuzzleBuilder\Uniqueness\Placement;

$board = new CoverProblem(['a1', 'a2', 'a3', 'b1', 'b2', 'b3'], [
    new Placement('h-a1', ['a1', 'a2'], 'domino'),
    new Placement('h-a2', ['a2', 'a3'], 'domino'),
    new Placement('h-b1', ['b1', 'b2'], 'domino'),
    new Placement('h-b2', ['b2', 'b3'], 'domino'),
    new Placement('v-1', ['a1', 'b1'], 'domino'),
    new Placement('v-2', ['a2', 'b2'], 'domino'),
    new Placement('v-3', ['a3', 'b3'], 'domino'),
]);
$search = new CoverSearch();

$search->search($board)->outcome;                // Outcome::Ambiguous : deux pavages trouvés, assez pour le dire
$search->search($board, 10)->solutions;          // les trois pavages
$search->search($board->with('h-a1'))->outcome;  // Outcome::Unique
```

### Seule une recherche terminée dit « unique »

La recherche s'arrête à sa limite de solutions, 2 par défaut : une seconde solution suffit pour dire le plateau ambigu.
Elle s'arrête aussi à sa limite d'étapes, 100 000 par défaut et 10 000 000 au plus, pour qu'un plateau trop grand
réponde plutôt que jamais. D'où :

| Verdict | Quand |
|---|---|
| `Ambiguous` | Deux solutions ou plus trouvées, que la recherche soit allée au bout ou non |
| `Unique` | Une solution, et toutes les possibilités essayées |
| `Impossible` | Aucune solution, et toutes les possibilités essayées ; ou des indices qui se chevauchent |
| `Undecided` | La recherche arrêtée à une limite avec moins de deux solutions |

Un aperçu montre la seconde solution dès qu'il en trouve une ; il ne dit « unique » que sur `Unique`.

### Les exemplaires d'une pièce

Les exemplaires d'une même pièce ne sont pas distingués : les placements d'une même sorte de pièce sur les mêmes cases
n'en font qu'un, le premier gardé, et échanger deux dominos ne donne pas une autre solution. Une pièce d'une autre sorte
sur les mêmes cases est un autre placement.

Le troisième argument de `CoverProblem` compte les pièces : `['domino' => 2, 'monomino' => 2]` en pose deux de chaque
dans chaque solution, ni plus ni moins. Une pièce sans compte se pose autant de fois qu'il le faut.

### Les indices

`CoverProblem::with(...$placements)` donne le même plateau avec des placements que toute solution contient : l'indice à
imprimer. Un placement inconnu ou donné deux fois est refusé ; des indices qui se chevauchent, ou qui épuisent une pièce
comptée, rendent le plateau `Impossible`.

### Bornes

Un plateau contient de 1 à 2 000 cases et 50 000 placements ; un nom — d'une case, d'un placement ou d'une pièce — de 1
à 64 octets ; une pièce est comptée de 1 à 1 000 fois ; une recherche s'arrête après 1 à 1 000 solutions. Hors de ces
bornes, `Exception\InvalidScenario` dit ce qui était attendu.

## Un second mot dans les lettres distribuées

Une équipe qui reçoit les tuiles de `CHIEN` peut aussi former `NICHE`. `Uniqueness\TileAnagrams` trouve les mots d'un
lexique formés avec chaque tuile une fois :

```php
use Tilttek\PuzzleBuilder\Uniqueness\TileAnagrams;

$anagrams = new TileAnagrams();
$anagrams->solutions(['C', 'H', 'I', 'E', 'N'], $lexicon);              // ['chien', 'niche', 'chine']
$anagrams->alternatives(['C', 'H', 'I', 'E', 'N'], 'chien', $lexicon);  // ['niche', 'chine'] : à accepter, ou à écarter par un indice
```

- Une tuile peut porter jusqu'à quatre lettres, comme `QU` : elle se pose entière. Avec `QU`, `A`, `I` et `S`, `QUAIS`
  se forme, jamais un mot qui sépare le `Q` de son `U`.
- Tuiles et mots se comparent comme les réponses, par l'`Answer\AnswerNormalizer` donné à `TileAnagrams` : casse
  ignorée, et accents retirés sauf si le normaliseur les garde — la règle du jeu sur les accents.
- Deux graphies d'un même mot comptent une fois, sous la première ; un mot que le normaliseur refuse, vide ou de plus
  de 200 caractères, n'en est pas un.
- Une équipe reçoit de 1 à 50 tuiles. Le lexique est lu une fois, à mesure, si bien qu'un générateur sur une grande
  liste de mots ne garde qu'un mot à la fois.
