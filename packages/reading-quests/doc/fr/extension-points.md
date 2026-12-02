<!-- phil-dev source-sha256=d19a5f8eb8bd8ed3ade635deb474c93e106c89bde2ac6c0d22337bdda83deace -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Tenir les livres | Implémentez `BookShelfInterface` sur le catalogue de l'application, ou construisez une `InMemoryBookShelf` au démarrage. |
| Garder la lecture | Stockez le `Progress` de `phil/reading-progress` par lecteur, par document et par numéro de lecture. |
| Tenir le journal | Donnez à `ReadingRecorder` et à `ReadingGoals` le `Journal` de `tilttek/activity`, sur l'`ActivityLog` de l'application. |
| Compter en pages ou en minutes | Passez à `ReadingActivities` la `ReadingMeasure` du site. |
| Enregistrer vous-même les activités | Appelez `ReadingActivities::between()` et enregistrez ce qu'elle retourne dans un journal ou une file d'attente à vous. |
| Construire les quêtes | Utilisez `ReadingSteps`, ou écrivez les verbes de `ReadingVerbs` dans la configuration des quêtes. |
| Choisir les livres par plus de faits | Mettez les faits sur les livres ; une étape les lit par leur nom. |
| Lire les objectifs de nombreux lecteurs | Gardez leurs totaux dans une projection de `tilttek/activity` sur les verbes `book.*`. |
| Déclarer les verbes | Passez au journal `ReadingVerbs::ALL` parmi ses verbes déclarés. |

## Ce que la bibliothèque ne fait pas

Elle ne garde aucun état, n'envoie aucun message et n'appelle aucun service : elle lit la progression reçue, écrit dans
le journal reçu et retourne. Elle ne lit jamais le temps qu'une page reste à l'écran, le nom ou le compte du lecteur,
ni le texte d'un livre : une activité porte une référence de ressource du lecteur, une référence du livre et les faits
du livre.

## Effacer un lecteur

La bibliothèque ne stocke rien d'un lecteur. Effacer un lecteur, c'est effacer ses activités avec `Journal::erase()` de
`tilttek/activity` et sa progression stockée dans l'application ; les quêtes oublient ce qu'elles ont gardé de lui par
leur propre effacement.
