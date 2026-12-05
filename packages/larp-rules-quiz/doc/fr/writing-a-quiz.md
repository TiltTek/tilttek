<!-- phil-dev source-sha256=4db9e84d5d54739233846fca9e410cb7221d1596316be56720e38df0fa030c3e -->
# Écrire un questionnaire

Un questionnaire de règles est une banque de questions sur les règles d'un jeu, le nombre de questions qu'un essai en
tire, le nombre de bonnes réponses qui permet de réussir, et la version des règles qu'il vérifie.

## Questions

Une `RuleQuestion` enveloppe une question de `tilttek/quiz` avec ce dont a besoin un questionnaire de règles :

| Champ | Rôle |
|---|---|
| `question` | N'importe quelle `Tilttek\Quiz\Contract\Question` : un bon choix, plusieurs, vrai ou faux, une réponse saisie ou numérique. |
| `topic` | La règle que vérifie la question. Plusieurs questions peuvent vérifier un même sujet ; un essai en pose une seule tant que la banque le permet. |
| `explanation` | La règle expliquée, affichée juste après la réponse, juste ou fausse : texte UTF-8 de 1 à 2 000 octets. |
| `section` | Facultative : la section des règles à lire, sous forme d'un identifiant que l'application transforme en lien. |
| `mandatory` | Facultatif : posée à chaque essai et à bien répondre pour réussir, quel que soit le nombre de bonnes réponses. |

Une réponse n'est juste que si elle l'est en entier : une question qui donne un crédit partiel dans `tilttek/quiz` est
fausse ici sauf si chaque partie est juste, car une règle est connue ou ne l'est pas. Les points et les limites de
temps de la question ne sont pas lus.

```php
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

new RuleQuestion(
    SingleChoiceQuestion::trueOrFalse('night-fight', 'Fighting is allowed after dark.', false),
    topic: 'combat',
    explanation: 'No fighting after dark, for safety: the field is not lit.',
    section: 'combat.night',
);
```

## Le questionnaire

```php
use Tilttek\LarpRulesQuiz\RulesQuiz;

$quiz = new RulesQuiz('summer-camp', '2027', $questions, draw: 10, passMark: 8);
```

| Borne | Valeur |
|---|---|
| Questions dans une banque | De 1 à 500, chaque identifiant une seule fois. |
| Questions tirées | De 1 à 100, et pas plus que la banque n'en contient. |
| Questions obligatoires | Pas plus que les questions tirées. |
| Note de passage | De 1 au nombre de questions tirées. |
| Identifiants | De 1 à 128 lettres, chiffres, `_`, `.`, `:`, `@` ou `-`, commençant par une lettre ou un chiffre : le questionnaire, la version des règles, chaque question, chaque sujet et chaque section. |

Un participant réussit un essai quand il répond juste à au moins la note de passage, et à chaque question obligatoire
parmi elles.

## Le tirage

`Drawer` choisit les questions de chaque essai :

1. chaque question obligatoire ;
2. puis des questions sur les sujets que le participant a ratés la dernière fois qu'il les a rencontrés ;
3. puis des questions sur les sujets qu'il n'a jamais rencontrés ;
4. puis des questions sur les sujets qu'il connaît déjà.

Dans chaque groupe, l'ordre est aléatoire, et un sujet déjà tiré attend que tous les autres sujets de la banque soient
tirés : un essai ne répète un sujet que lorsque la banque n'en a plus d'autre. Les questions tirées sont ensuite posées
dans un ordre aléatoire. Le tirage lit la `Memory` du participant : chaque sujet qu'il a rencontré, avec si sa dernière
réponse sur ce sujet était juste. Elle contient 500 sujets au plus ; au-delà, le sujet répondu il y a le plus longtemps
est oublié.

Le `Drawer` emploie par défaut un `Random\Randomizer` sécurisé. Passez-en un bâti sur un moteur initialisé par un germe
pour rejouer un tirage dans les tests.

## En configuration

`RulesQuiz::fromArray()` lit un questionnaire à partir de valeurs simples, telles que les contient un fichier YAML,
JSON ou PHP, et `InMemoryRulesQuizCatalog::fromArray()` en lit plusieurs, chacun sous son identifiant :

```yaml
summer-camp:
    rules_version: '2027'
    draw: 10
    pass_mark: 8
    questions:
        stop-word:
            topic: safety
            prompt: What stops the game at once?
            choices: { cut: 'Saying "cut"', pause: Raising a hand }
            correct: cut
            explanation: 'Anyone may say "cut": the game stops around them.'
            section: safety.calls
            mandatory: true
        gear:
            topic: props
            prompt: What may you fight with?
            choices: { foam: Foam weapons, latex: Latex weapons, steel: Steel blades }
            correct: [foam, latex]
            explanation: Foam and latex weapons only, checked at the gate.
        night-fight:
            topic: combat
            prompt: Fighting is allowed after dark.
            truth: false
            true_label: Yes
            false_label: No
            explanation: No fighting after dark, for safety.
```

| Clé | Prend |
|---|---|
| `rules_version`, `draw`, `pass_mark`, `questions` | Le questionnaire : du texte, un entier, un entier, et les questions sous leurs identifiants. |
| `topic`, `prompt`, `explanation` | Du texte, pour chaque question. |
| `section` | Du texte, facultatif. |
| `mandatory` | Facultatif, `true` ou `false`. |
| `choices` et `correct` | Des choix sous leurs identifiants, avec un bon choix sous forme de texte ou plusieurs sous forme de liste, tous nécessaires. |
| `truth` | `true` ou `false`, pour une question de vrai ou faux, à la place de `choices` et `correct`. |
| `true_label`, `false_label` | Libellés facultatifs d'une question de vrai ou faux ; `True` et `False` par défaut. |

Une clé que le lecteur ne connaît pas est refusée, afin qu'une faute de frappe ne passe pas en silence ; une valeur du
mauvais type, une question qui donne `truth` avec `choices`, ou des libellés de vrai et faux sans `truth`, le sont
aussi. Les erreurs de `tilttek/quiz` — deux choix avec un même identifiant, un bon choix qui n'est pas un choix, un
énoncé vide — arrivent enveloppées dans `InvalidRulesQuiz`, avec l'original comme exception précédente.
