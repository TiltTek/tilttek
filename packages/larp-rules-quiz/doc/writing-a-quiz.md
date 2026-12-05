# Writing a quiz

A rules quiz is a bank of questions on the rules of one game, the number of questions an attempt draws, the number of
right answers that passes, and the version of the rules it tests.

## Questions

A `RuleQuestion` wraps a question of `tilttek/quiz` with what a rules quiz needs:

| Field | Role |
|---|---|
| `question` | Any `Tilttek\Quiz\Contract\Question`: one right choice, several, true or false, a typed or a numeric answer. |
| `topic` | The rule the question tests. Several questions may test one topic; an attempt asks one of them while the bank allows it. |
| `explanation` | The rule explained, shown right after the answer, right or wrong: 1 to 2 000 bytes of UTF-8 text. |
| `section` | Optional: the section of the rules to read, as an identifier the application turns into a link. |
| `mandatory` | Optional: asked at every attempt and to be answered right to pass, whatever the count. |

An answer counts as right only when it is right in full: a question that gives partial credit in `tilttek/quiz` is
wrong here unless every part is right, since a rule is known or it is not. Points and time limits of the question are
not read.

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

## The quiz

```php
use Tilttek\LarpRulesQuiz\RulesQuiz;

$quiz = new RulesQuiz('summer-camp', '2027', $questions, draw: 10, passMark: 8);
```

| Bound | Value |
|---|---|
| Questions in a bank | 1 to 500, each identifier once. |
| Questions drawn | 1 to 100, and no more than the bank holds. |
| Mandatory questions | No more than the questions drawn. |
| Pass mark | 1 to the number drawn. |
| Identifiers | 1 to 128 letters, digits, `_`, `.`, `:`, `@` or `-`, starting with a letter or a digit: the quiz, the version of the rules, each question, topic and section. |

A participant passes an attempt when they answer at least the pass mark right and every mandatory question among
them.

## The draw

`Drawer` picks the questions of each attempt:

1. every mandatory question;
2. then questions on topics the participant missed the last time they met them;
3. then questions on topics they never met;
4. then questions on topics they already know.

Within each group the order is random, and a topic already drawn waits until every other topic of the bank is drawn:
an attempt repeats a topic only when the bank has no other left. The questions drawn are then asked in a random order.
The draw reads the participant's `Memory`: each topic they met, with whether their last answer on it was right. It
holds at most 500 topics; past that, the topic answered longest ago is forgotten.

The `Drawer` uses a secure `Random\Randomizer` by default. Pass one on a seeded engine to replay a draw in tests.

## In configuration

`RulesQuiz::fromArray()` reads a quiz from plain values, as YAML, JSON or a PHP file holds it, and
`InMemoryRulesQuizCatalog::fromArray()` reads several, each under its identifier:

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

| Key | Takes |
|---|---|
| `rules_version`, `draw`, `pass_mark`, `questions` | The quiz: text, integer, integer, and the questions under their identifiers. |
| `topic`, `prompt`, `explanation` | Text, for every question. |
| `section` | Optional text. |
| `mandatory` | Optional, `true` or `false`. |
| `choices` and `correct` | Choices under their identifiers, with one right choice as text or several as a list, all of them needed. |
| `truth` | `true` or `false`, for a question of true or false, instead of `choices` and `correct`. |
| `true_label`, `false_label` | Optional labels of a question of true or false; `True` and `False` by default. |

A key the reader does not know is refused, so a typing error does not pass silently; a value of the wrong type, a
question that gives `truth` with `choices`, or labels of true and false without `truth`, too. The errors of
`tilttek/quiz` — two choices with one identifier, a right choice that is not a choice, a blank prompt — come wrapped
in `InvalidRulesQuiz`, with the original as the previous exception.
