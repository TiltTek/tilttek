<!-- phil-dev source-sha256=fa8ebbf26c6fd4081ec032ebdd1f9c49fd5e681eb9cdaf1fdad2206c606869c8 -->
# tilttek/larp-rules-quiz

**Assurez-vous que chaque joueur connaît les règles avant sa première partie de GN : un questionnaire tiré d'une
banque de questions, l'explication de chaque règle juste après la réponse, des questions de sécurité obligatoires et
des reprises illimitées.**

tilttek/larp-rules-quiz est une bibliothèque PHP simple, bâtie sur `tilttek/quiz`. Les organisateurs d'un jeu de rôle
grandeur nature écrivent une banque de questions sur leurs règles ; chaque participant fait, avant la partie, un essai
tiré de cette banque, lit pourquoi chaque réponse est juste ou fausse, et refait le questionnaire jusqu'à ce qu'il le
réussisse. Le comptoir d'accueil ne lit qu'une chose : réussi sur l'édition courante des règles, ou pas encore.

- **Une banque, tirée à chaque essai** : jusqu'à 500 questions réparties en sujets ; un essai en tire jusqu'à 100, une
  question par sujet tant que la banque le permet, dans un ordre aléatoire, avec un générateur aléatoire sécurisé.
- **Les règles pas encore connues d'abord** : le tirage pose les sujets que le participant a ratés la dernière fois,
  puis ceux jamais rencontrés, puis ceux déjà connus.
- **Apprendre en chemin** : chaque réponse montre aussitôt si elle était juste, l'explication de la règle et la
  section des règles à lire.
- **Questions obligatoires** : un appel de sécurité ou un mot d'arrêt est posé à chaque essai et doit être bien répondu
  pour réussir, quel que soit le nombre de bonnes réponses.
- **Reprises illimitées, aucun score à exhiber** : ni points, ni insigne, ni classement ; le nombre de bonnes réponses
  est pour le participant et les organisateurs, l'autorisation dit réussi ou non.
- **Une édition des règles** : une réussite vaut pour la version des règles sur laquelle elle a été obtenue ; une
  nouvelle édition demande à tous de réussir de nouveau.
- **Écrit en configuration** : une banque se lit à partir de valeurs simples — YAML, JSON, tableaux PHP — dont chaque
  clé est vérifiée, et son lecteur est soumis au fuzzing.
- **Peu de données gardées, sûr avec les workers** : la progression garde si chaque réponse était juste, jamais la
  réponse elle-même ; valeurs immuables, service sans état, et un magasin qui enregistre par-dessus la version dont il
  est parti.

## État

| Partie | État |
|---|---|
| `RuleQuestion`, `RulesQuiz` et sa forme en valeurs simples | Implémenté, testé et soumis au fuzzing |
| `Drawer`, `Memory`, `TopicState` | Implémenté et testé |
| `Attempt`, `Result`, `Outcome`, `Feedback` | Implémenté et testé |
| `Progress`, `Pass`, `Clearance` et leur forme stockée | Implémenté et testé |
| `RulesQuizzes` : commencer, répondre, résultat, autorisation, effacement | Implémenté et testé |
| Événements `RulesQuizPassed` et `RulesQuizToRetake` | Implémenté et testé |
| Magasins en mémoire et leurs contrats | Implémenté et testé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Écrire un questionnaire](doc/fr/writing-a-quiz.md) | Questions, sujets, explications, questions obligatoires, tirage, note de passage, configuration. |
| [Faire le questionnaire](doc/fr/taking-the-quiz.md) | Essais, rétroaction, résultats, reprises, autorisation que lit un comptoir d'accueil, nouvelles éditions des règles. |
| [Stockage](doc/fr/storing.md) | Les contrats des magasins, la forme stockée, les versions et les réponses concurrentes, l'effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzzing et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/larp-rules-quiz
```

```php
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\Quiz\Answer\ChoiceAnswer;

$catalog = InMemoryRulesQuizCatalog::fromArray([
    'summer-camp' => [
        'rules_version' => '2027',
        'draw' => 2,
        'pass_mark' => 2,
        'questions' => [
            'stop-word' => [
                'topic' => 'safety', 'prompt' => 'What stops the game at once?',
                'choices' => ['cut' => 'Saying "cut"', 'pause' => 'Raising a hand'], 'correct' => 'cut',
                'explanation' => 'Anyone may say "cut": the game stops around them.', 'section' => 'safety.calls',
                'mandatory' => true,
            ],
            'night-fight' => [
                'topic' => 'combat', 'prompt' => 'Fighting is allowed after dark.', 'truth' => false,
                'explanation' => 'No fighting after dark, for safety.', 'section' => 'combat.night',
            ],
        ],
    ],
]);

$quizzes = new RulesQuizzes($catalog, new InMemoryProgressStore(), $dispatcher, $clock);
$quizzes->begin('summer-camp', 'member:44');                    // the questions drawn
$question = $quizzes->current('summer-camp', 'member:44');      // the RuleQuestion to show
$feedback = $quizzes->answer('summer-camp', 'member:44', ChoiceAnswer::of('cut'));
$feedback->right;                                               // true
$feedback->explanation();                                       // why, right after the answer
$quizzes->clearance('summer-camp', 'member:44')->isCleared();   // what the check-in desk reads
```

## Prérequis

PHP 8.5 ou une version plus récente avec `ext-mbstring` ; `tilttek/quiz` pour les questions et leur correction,
`psr/clock` et `psr/event-dispatcher`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
