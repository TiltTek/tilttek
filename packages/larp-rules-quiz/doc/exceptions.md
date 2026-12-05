# Exceptions

Every exception of the library implements `Exception\RulesQuizExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidRulesQuiz` | `InvalidArgumentException` | A quiz, a question, its configuration, an identifier, an attempt or a stored progress is out of its shape or its bounds. |
| `RulesQuizRefused` | `DomainException` | No quiz has the identifier given, no attempt is under way, or the rules changed since the attempt began. |
| `RulesQuizConflict` | `RuntimeException` | Another request saved the participant's progress first. |

An answer of the wrong kind for its question — a `NumberAnswer` to a question of choices — raises `InvalidQuiz` of
`tilttek/quiz`, as the question's own grading does.

## Messages

| Message | Cause |
|---|---|
| `The explanation of the question "night" is 1 to 2000 bytes of text.` | An explanation empty, blank or too long. |
| `The rules quiz "safety" draws 1 to 100 questions, and no more than it holds (4); 5 asked.` | A draw out of bounds. |
| `The rules quiz "q" draws 1 questions, fewer than its 2 mandatory ones.` | More mandatory questions than drawn. |
| `The pass mark of the rules quiz "safety" is 1 to 3 right answers; 4 asked.` | A pass mark out of bounds. |
| `The question "night" has an unknown key "hint"; it takes "topic", "prompt", …` | A key of the configuration the reader does not know. |
| `"member:7" has no attempt under way at the rules quiz "safety": begin one first.` | An answer without an attempt. |
| `The rules of the quiz "safety" changed since the attempt 1 began: begin a new one.` | A new version of the rules, or a question gone from the bank. |
| `No rules quiz has the identifier "combat".` | An unknown quiz. |
| `The progress of "member:7" in the rules quiz "safety" is at version 1, not 0.` | `RulesQuizConflict`. |
