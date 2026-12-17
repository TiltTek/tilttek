<!-- phil-dev source-sha256=6a387776f9c8c879d8ebfb2f7d4dcfeff335cd7e0a950911416e1629bb6f26dd -->
# Référence

| Type | Rôle |
|---|---|
| `Scenario` | Les énigmes et la finale d'un scénario, son graphe vérifié ; lu depuis des valeurs simples ou du JSON |
| `Puzzle` | Une énigme : identifiant, titre, vérification des réponses, indices, déverrouillage |
| `Unlock` | Quand une énigme s'ouvre : énigmes exigées, combien d'entre elles, résolutions du scénario, ou par l'animateur |
| `Hint` | Un palier d'indices : son texte et sa pénalité en secondes |
| `PuzzleEngine` | Les propositions, les indices, les énigmes ouvertes ou sautées par l'animateur, les états et la vue |
| `Progress` | Où en est une équipe : résolutions, énigmes ouvertes, indices, propositions ; écrit et relu en valeurs simples |
| `PuzzleStatus` | `Locked`, `Open` ou `Solved` |
| `GuessOutcome` | `Correct`, `Partial`, `Wrong` ou `Throttled` |
| `GuessResult` | Ce qu'a donné une proposition ou un saut, et l'avancement après lui |
| `HintResult` | L'indice révélé, son palier, les paliers restants, et l'avancement après lui |
| `Answer\AnswerKey` | Les réponses acceptées et partielles, normalisées, comparées en temps constant |
| `Answer\AnswerNormalizer` | La façon dont réponses et propositions sont normalisées : casse, accents, ponctuation, espaces |
| `Answer\Verdict` | Ce qu'une vérification dit d'une proposition : correcte, partielle avec son message, ou fausse |
| `Record\Solved` | Une énigme résolue, à une heure, peut-être sautée |
| `Record\HintTaken` | Un palier d'indices révélé, à une heure, demandé ou envoyé |
| `View\ScenarioView` | Ce que les joueurs voient de leur partie |
| `View\PuzzleView` | Ce que les joueurs voient d'une énigme |
| `Limiter\Allowance` | Si une proposition est vérifiée maintenant, et quand elle le sera |
| `Limiter\RateLimiterGuessLimiter` | Propositions comptées par un limiteur de `symfony/rate-limiter` |
| `Limiter\InMemoryGuessLimiter` | Propositions comptées dans une fenêtre fixe, en mémoire |
| `Cipher\GameCipher` | Un chiffre de jeu : son nom, la façon dont il chiffre et déchiffre un texte avec une clé |
| `Cipher\Caesar` | Chaque lettre décalée du même nombre de rangs |
| `Cipher\Vigenere` | Chaque lettre décalée par la lettre suivante d'un mot-clé |
| `Cipher\Pigpen` | Chaque lettre devenue le contour de sa case dans quatre grilles, remplies peut-être à partir d'un mot-clé |
| `Cipher\PigpenGlyph` | Une lettre en pigpen : son contour et son point |
| `Cipher\PigpenShape` | Les treize contours des cases du pigpen, chacun avec le caractère qui le dessine |
| `Uniqueness\CoverProblem` | Un plateau à couvrir exactement : ses cases, ses placements, ses pièces comptées et ses indices |
| `Uniqueness\Placement` | Une façon de poser une pièce : les cases qu'elle couvre et sa sorte de pièce |
| `Uniqueness\CoverSearch` | L'algorithme X, borné en solutions et en étapes |
| `Uniqueness\CoverReport` | Les solutions trouvées, si la recherche est allée au bout, ses étapes et son verdict |
| `Uniqueness\Outcome` | `Unique`, `Ambiguous`, `Impossible` ou `Undecided` |
| `Uniqueness\TileAnagrams` | Les mots d'un lexique formés avec toutes les tuiles distribuées |
| `Contract\AnswerCheck` | La façon dont les propositions d'une énigme sont vérifiées |
| `Contract\GuessLimiter` | Combien de propositions une équipe fait sur une énigme dans une période |
| `Event\PuzzleSolved` | Une énigme résolue ou sautée |
| `Event\PartialAnswerGiven` | Une réponse partielle |
| `Event\WrongAnswerGiven` | Une mauvaise réponse |
| `Event\GuessThrottled` | Une proposition au-delà de la limite |
| `Event\HintRevealed` | Un indice révélé |
| `Event\PuzzleOpened` | Une énigme ouverte par une résolution ou par l'animateur |
| `Event\ScenarioCompleted` | Un scénario terminé |

`Instant` est interne : la seule façon dont la bibliothèque écrit une heure, en UTC. `Cipher\Alphabet`, les lettres que
chiffrent les chiffres de jeu, et `Uniqueness\CoverWalk`, une exécution d'une recherche, le sont aussi.

## Exceptions

| Exception | Lancée quand |
|---|---|
| `Exception\PuzzleBuilderException` | L'interface de toutes les exceptions de la bibliothèque |
| `Exception\InvalidScenario` | Un scénario, une énigme, une clé de réponses, un indice, un déverrouillage ou un limiteur que la bibliothèque refuse ; un plateau, un placement, une recherche, des tuiles ou une réponse à vérifier hors de leurs bornes |
| `Exception\InvalidCipher` | Un texte ou une clé qu'un chiffre de jeu refuse : pas en UTF-8, trop long, ou une clé hors de sa forme |
| `Exception\InvalidAnswer` | Une proposition qui n'est pas en UTF-8, vide une fois normalisée, ou de plus de 200 caractères |
| `Exception\InvalidProgress` | Un avancement stocké qui ne se relit pas d'après son scénario |
| `Exception\PuzzleRefused` | Un coup que la partie n'autorise pas : une énigme inconnue, verrouillée, résolue, déjà ouverte ou sans indice restant ; une équipe nommée par une adresse courriel |

Rien ne change quand une exception est lancée. Chaque message dit ce qui était attendu, comme
`The puzzle "vault" is still locked.`
