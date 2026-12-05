<!-- phil-dev source-sha256=95a0678a80e03dcf7523366c2895b98dd318f92a7267c52e86c5f87da32461bd -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\RulesQuizExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidRulesQuiz` | `InvalidArgumentException` | Un questionnaire, une question, sa configuration, un identifiant, un essai ou une progression stockée sort de sa forme ou de ses bornes. |
| `RulesQuizRefused` | `DomainException` | Aucun questionnaire n'a l'identifiant donné, aucun essai n'est en cours, ou les règles ont changé depuis le début de l'essai. |
| `RulesQuizConflict` | `RuntimeException` | Une autre requête a enregistré la progression du participant en premier. |

Une réponse d'un mauvais genre pour sa question — une `NumberAnswer` à une question à choix — lève `InvalidQuiz` de
`tilttek/quiz`, comme la correction de la question elle-même.

## Messages

| Message | Cause |
|---|---|
| `The explanation of the question "night" is 1 to 2000 bytes of text.` | Une explication vide, blanche ou trop longue. |
| `The rules quiz "safety" draws 1 to 100 questions, and no more than it holds (4); 5 asked.` | Un tirage hors des bornes. |
| `The rules quiz "q" draws 1 questions, fewer than its 2 mandatory ones.` | Plus de questions obligatoires que de questions tirées. |
| `The pass mark of the rules quiz "safety" is 1 to 3 right answers; 4 asked.` | Une note de passage hors des bornes. |
| `The question "night" has an unknown key "hint"; it takes "topic", "prompt", …` | Une clé de la configuration que le lecteur ne connaît pas. |
| `"member:7" has no attempt under way at the rules quiz "safety": begin one first.` | Une réponse sans essai. |
| `The rules of the quiz "safety" changed since the attempt 1 began: begin a new one.` | Une nouvelle version des règles, ou une question retirée de la banque. |
| `No rules quiz has the identifier "combat".` | Un questionnaire inconnu. |
| `The progress of "member:7" in the rules quiz "safety" is at version 1, not 0.` | `RulesQuizConflict`. |
