<!-- phil-dev source-sha256=17488ad9cf068ebb7f427fdfaad27ff836d005c8f2dd15bcd50fcafbc8cea084 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\LarpCheckinExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Levée quand |
|---|---|
| `InvalidLarpCheckin` (`InvalidArgumentException`) | Un participant, une règle d'entrée, des règles, une liste de participants ou un don sort de sa forme ou de ses bornes, ou une forme stockée n'est pas l'une de celles qu'écrit la bibliothèque. Le message d'une forme stockée nomme d'abord la place : `checkpoints[0].rules.waiver: true or false.` |
| `AwardRefused` (`DomainException`) | Un don ne donnerait d'expérience à personne : personne des rôles nommés n'est entré. |

`LarpAttributes` et `EntryDesk` laissent passer `RulesQuizRefused` de tilttek/larp-rules-quiz quand le questionnaire
qu'on leur donne n'existe pas. Dans le bundle, une règle qui échoue refuse le titre : une porte se ferme plutôt que de
s'ouvrir sur une erreur.
