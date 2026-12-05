<!-- phil-dev source-sha256=8a94efb71e94a41d1ded1551aafa91dbe8e089f466f25246dbcf916bca48780a -->
# Stockage

## La progression

La bibliothèque garde une `Progress` par participant et par questionnaire :

| Champ | Rôle |
|---|---|
| `quiz`, `participant` | À qui est la progression, dans quel questionnaire. |
| `memory` | Chaque sujet rencontré, avec si la dernière réponse sur ce sujet était juste. |
| `attempt` | L'essai en cours, ou le dernier terminé ; `open()` ne donne qu'un essai en cours. |
| `attempts` | Combien d'essais ont été commencés, le numéro du dernier. |
| `pass` | La dernière `Pass` : la version des règles, l'essai, le moment où il a pris fin. |
| `version` | Commence à 1 avec le premier essai et augmente de un à chaque changement. |

Une `Progress` est immuable : `begin()` et `answer()` en donnent une nouvelle, une version plus loin. L'essai garde si
chaque réponse était juste, jamais la réponse elle-même, et copie la note de passage et les questions obligatoires du
questionnaire quand il commence, afin que son résultat ne change pas si le questionnaire change.

## Le contrat du magasin

`ProgressStoreInterface` a trois méthodes :

| Méthode | Fait |
|---|---|
| `find($quiz, $participant)` | La progression stockée, ou null. |
| `save($progress)` | Stocke la progression par-dessus la version dont elle est partie, une de moins que la sienne ; lève `RulesQuizConflict` quand la version stockée est une autre. Une progression à la version 1 est enregistrée quand rien n'est stocké. |
| `eraseParticipant($participant)` | Oublie le participant dans chaque questionnaire, et dit combien de progressions sont parties. |

Avec une base de données, `save()` est une seule instruction qui compare la version, de sorte que deux requêtes ne
peuvent pas gagner toutes les deux :

```sql
UPDATE rules_quiz_progress SET data = :data, version = :version
 WHERE quiz = :quiz AND participant = :participant AND version = :version - 1
```

et un `INSERT` pour la version 1, dont la clé unique sur `(quiz, participant)` refuse une deuxième insertion. Aucune
ligne modifiée, ou une clé en double, est un `RulesQuizConflict`.

## La forme stockée

`Progress::toArray()` donne des valeurs simples — chaînes, entiers, booléens, listes — qui tiennent dans une colonne
JSON, et `Progress::fromArray()` les relit en vérifiant chaque valeur : une forme stockée modifiée à la main ou par un
autre programme lève `InvalidRulesQuiz` plutôt que de donner une progression mal formée. Les heures sont écrites en
RFC 3339 avec les millisecondes. `Attempt` et `Memory` ont la même paire de méthodes.

`InMemoryProgressStore` garde les progressions en mémoire, pour les tests et pour un processus qui ne garde rien.

## Effacer un participant

`RulesQuizzes::erase()` demande au magasin d'oublier le participant dans chaque questionnaire : sa mémoire, ses essais
et sa réussite. Les événements envoyés auparavant ne nomment que des identifiants ; ce que l'application en a consigné
lui revient d'effacer.
