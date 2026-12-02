<!-- phil-dev source-sha256=9a6613e50382082162eced7a7792fe47874902bad6c2172fafb6e018060bc0b4 -->
# Exceptions

Toute exception de la bibliothèque implémente `Exception\ReadingQuestsExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidReadingQuest` | `InvalidArgumentException` | Un livre, une définition d'étagère, une mesure, un numéro de lecture, un lecteur, les faits d'une étape ou un objectif est hors de sa forme ou de ses bornes ; une mesure en pages rencontre un livre sans nombre de pages. |
| `UnknownBook` | `OutOfBoundsException` | L'étagère ne contient aucun livre de l'identifiant demandé. |

Les paquets sous-jacents lèvent les leurs : `Progress::record()` lève les exceptions de `phil/reading-progress` pour un
identifiant de lecteur ou une position hors de sa forme, `Journal::record()` lève celles de `tilttek/activity` pour un
geste daté hors de sa fenêtre ou une clé enregistrée pour un autre geste, et le code ou la cible d'une étape hors de sa
forme lève `InvalidQuest` de `tilttek/quests`.

## Messages

| Message | Cause |
|---|---|
| `A book has 1 to 100000 pages; "tome" has 0.` | Un nombre de pages hors des bornes. |
| `The book "tome" cannot set the fact "unit": the library sets it on the activities of reading.` | Le fait réservé. |
| `The book "rulebook" has no page count: give it one, or measure in minutes.` | Une mesure en pages et un livre sans pages. |
| `The book "rulebook" is not the document "atlas".` | Le livre donné n'est pas celui du document. |
| `A reading is numbered 1 to 1000; 0 is not.` | Un numéro de lecture hors des bornes. |
| `The reader "reader44" is not a resource reference such as "member:44".` | Un lecteur sans genre. |
| `The shelf holds no book "atlas".` | `UnknownBook`. |
