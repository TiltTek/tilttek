<!-- phil-dev source-sha256=039f1124d9b94b321fd410536604269c771f3db4011aff8cd3a60028551f3224 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-rules-quiz` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `RuleQuestion` : une question de `tilttek/quiz` avec le sujet qu'elle vérifie, l'explication de la règle (texte UTF-8
  de 1 à 2 000 octets), une section facultative des règles, et son caractère obligatoire ou non ; une réponse n'est
  juste que si elle l'est en entier.
- `RulesQuiz` : une banque de 1 à 500 questions, de 1 à 100 tirées par essai, une note de passage de 1 au nombre de
  questions tirées, pas plus de questions obligatoires que de questions tirées, et la version des règles qu'elle
  vérifie ; `fromArray()` la lit à partir de valeurs simples, chaque clé et chaque type étant vérifiés, les erreurs de
  `tilttek/quiz` étant enveloppées.
- `Drawer` : chaque question obligatoire, puis les sujets ratés en dernier, jamais rencontrés, puis connus, au hasard
  dans chaque groupe et une question par sujet tant que la banque le permet, posées dans un ordre aléatoire, avec un
  générateur aléatoire sécurisé par défaut.
- `Memory` et `TopicState` : chaque sujet rencontré et si sa dernière réponse était juste, 500 sujets au plus, les
  plus anciens oubliés en premier, avec leur forme stockée.
- `Attempt`, `Result` et `Outcome` : les questions tirées, si chaque réponse était juste (jamais la réponse
  elle-même), la note de passage et les questions obligatoires copiées au départ ; réussi avec assez de bonnes
  réponses et chaque question obligatoire.
- `Feedback` : juste ou non, l'explication et la section de la règle, la question suivante, et le résultat après la
  dernière réponse.
- `Progress`, `Pass` et `Clearance` : une progression immuable et versionnée par participant et par questionnaire, sa
  forme stockée étant vérifiée à la lecture ; une réussite vaut pour la version des règles sur laquelle elle a été
  obtenue.
- `RulesQuizzes` : commencer un essai (un essai inachevé est abandonné), la question courante, répondre, le dernier
  résultat, l'autorisation pour un comptoir d'accueil, et l'effacement ; reprises illimitées ; un essai commencé sur
  d'anciennes règles est refusé.
- `Event\RulesQuizPassed` et `Event\RulesQuizToRetake`, qui ne nomment que des identifiants.
- `Contract\RulesQuizCatalogInterface`, `Contract\ProgressStoreInterface`, `Store\InMemoryRulesQuizCatalog` (aussi à
  partir de valeurs simples) et `Store\InMemoryProgressStore`, qui enregistre par-dessus la version.
- `Exception\RulesQuizExceptionInterface`, `InvalidRulesQuiz`, `RulesQuizRefused` et `RulesQuizConflict`.
- La cible de fuzzing `rules-quiz` et le banc d'essai d'un tirage, d'une réponse et d'une progression stockée relue.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
