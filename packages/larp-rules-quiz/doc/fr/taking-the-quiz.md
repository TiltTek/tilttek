<!-- phil-dev source-sha256=80f948c32e0929ca1162b71b13c5eb5e8b842bcc95a5cc314e234e3b476fce37 -->
# Faire le questionnaire

`RulesQuizzes` exécute le questionnaire pour chaque participant. Un participant est n'importe quel identifiant que
donne l'application — un membre, une inscription, une fiche de personnage — et la bibliothèque ne lit rien d'autre de
lui.

## Un essai

```php
$attempt = $quizzes->begin('summer-camp', 'member:44');
$question = $quizzes->current('summer-camp', 'member:44');     // the RuleQuestion to show
$feedback = $quizzes->answer('summer-camp', 'member:44', $answer);
```

`begin()` tire les questions et retourne l'`Attempt` : son numéro, la version des règles, les questions dans l'ordre où
elles sont posées. `current()` donne la question à laquelle répondre maintenant, ou null quand aucun essai n'est en
cours. `answer()` corrige la réponse sur le serveur avec la question de `tilttek/quiz` et passe à la question
suivante.

Commencer un nouvel essai alors qu'un autre est en cours abandonne l'essai inachevé : il ne compte pour rien, mais les
sujets déjà répondus restent dans la mémoire du participant.

## La rétroaction

La `Feedback` de chaque réponse contient :

| Champ | Rôle |
|---|---|
| `question` | La `RuleQuestion` répondue. |
| `right` | Si la réponse était juste en entier. |
| `explanation()`, `section()` | La règle expliquée, et où la lire. |
| `next` | L'identifiant de la question suivante, ou null après la dernière. |
| `result` | Le `Result` quand la réponse termine l'essai, sinon null ; `isLast()` le dit. |

La rétroaction ne nomme pas le bon choix : c'est l'explication qui le fait, dans les mots choisis par les
organisateurs.

## Résultat et reprises

La dernière réponse termine l'essai. Son `Result` donne l'`Outcome` — `Passed`, ou `Retake` — le nombre de bonnes
réponses, le nombre de questions posées, la note de passage, les questions ratées dans l'ordre où elles ont été posées,
et les obligatoires parmi elles. `lastResult()` le relit plus tard.

La fin d'un essai envoie `RulesQuizPassed` ou `RulesQuizToRetake`. Les deux nomment le questionnaire, le participant,
la version des règles et le numéro de l'essai, jamais le nombre de bonnes réponses.

Les reprises sont illimitées : `begin()` tire un nouvel essai, en posant d'abord les sujets ratés au dernier. Un
participant qui a réussi peut refaire le questionnaire pour s'exercer ; un essai ultérieur échoué ne lui retire pas sa
réussite.

Le nombre de bonnes réponses est pour le participant et les organisateurs. La bibliothèque ne donne ni points, ni
insigne, ni classement pour ce questionnaire : c'est une condition de sécurité, pas un jeu.

## L'autorisation

```php
$clearance = $quizzes->clearance('summer-camp', 'member:44');
$clearance->isCleared();      // passed on the current version of the rules
$clearance->passedAt;         // when, or null
```

Un comptoir d'accueil lit la `Clearance` : le questionnaire, le participant, la version courante des règles, et le
moment où le participant a réussi sur cette version. Elle n'en dit pas plus.

## Une nouvelle édition des règles

Changer `rules_version` demande à chaque participant de réussir de nouveau : une réussite vaut pour la version sur
laquelle elle a été obtenue, et l'autorisation lit la version courante du questionnaire. Un essai commencé sur
d'anciennes règles est refusé à sa prochaine question avec `RulesQuizRefused`, tout comme un essai dont la question
courante a quitté la banque ; le participant en commence un nouveau.

## Requêtes concurrentes

Chaque appel lit la progression une fois et l'enregistre une fois, par-dessus la version lue. Quand deux requêtes d'un
même participant se croisent — deux onglets, une réponse renvoyée —, le second enregistrement lève
`RulesQuizConflict`, et rien n'est compté deux fois. L'application relit la question courante et l'affiche.
