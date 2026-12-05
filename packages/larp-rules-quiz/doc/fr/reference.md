<!-- phil-dev source-sha256=f88e891f5a8a4bccdbe2592c2d63a84a47634ac2fc3a983c092121d9e912bf36 -->
# Référence

Chaque type public du paquet, avec son rôle.

## Écrire un questionnaire

| Type | Rôle |
|---|---|
| `RuleQuestion` | Une question de `tilttek/quiz` avec son sujet, l'explication de la règle, sa section et son caractère obligatoire ou non. |
| `RulesQuiz` | Une banque d'au plus 500 questions, le nombre qu'un essai en tire, la note de passage et la version des règles ; lue à partir de valeurs simples par `fromArray()`. |
| `Drawer` | Tire les questions d'un essai : les obligatoires, puis les sujets ratés, jamais rencontrés et connus, un par sujet tant que la banque le permet. |
| `Memory` | Les sujets qu'un participant a rencontrés, chacun avec le résultat de sa dernière réponse. |
| `TopicState` | `Missed` ou `Known`. |

## Faire le questionnaire

| Type | Rôle |
|---|---|
| `RulesQuizzes` | Commence les essais, reçoit les réponses, donne le dernier résultat et l'autorisation, efface un participant. |
| `Attempt` | Les questions tirées pour un essai, dans l'ordre, et si chaque réponse était juste. |
| `Feedback` | Ce qui suit une réponse : juste ou non, l'explication, la question suivante, le résultat après la dernière. |
| `Result` | Le résultat d'un essai terminé, le nombre de bonnes réponses, les questions ratées. |
| `Outcome` | `Passed` ou `Retake`. |
| `Clearance` | Si un participant a réussi sur la version courante des règles, et quand. |

## Stockage

| Type | Rôle |
|---|---|
| `Progress` | Ce que la bibliothèque garde d'un participant dans un questionnaire, immuable et versionné, avec sa forme stockée. |
| `Pass` | La dernière réussite : la version des règles, l'essai, le moment. |
| `Contract\ProgressStoreInterface` | Trouve les progressions, les enregistre par-dessus la version et les efface. |
| `Contract\RulesQuizCatalogInterface` | Trouve un questionnaire par son identifiant. |
| `Store\InMemoryProgressStore` | Les progressions en mémoire. |
| `Store\InMemoryRulesQuizCatalog` | Les questionnaires en mémoire, à partir d'objets ou de valeurs simples. |

## Événements

| Type | Rôle |
|---|---|
| `Event\RulesQuizPassed` | Un participant a réussi : le questionnaire, le participant, la version des règles, l'essai. |
| `Event\RulesQuizToRetake` | Un participant a terminé un essai sans réussir, avec les mêmes identifiants. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\RulesQuizExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidRulesQuiz` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\RulesQuizRefused` | Un coup que l'état du participant n'autorise pas. |
| `Exception\RulesQuizConflict` | Une autre requête a enregistré la progression en premier. |
