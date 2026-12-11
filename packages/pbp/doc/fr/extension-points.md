<!-- phil-dev source-sha256=07dc9aadd5d57744a5bec7e5da97c421c77d326efbe381379bdf24b2d0706304 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les parties | Implémentez `Contract\PbpStoreInterface` ; le service vérifie chaque règle avant d'écrire, `saveScene()` refuse une scène qui ne suit pas la révision gardée, et `addPost()` garde le message et sa scène tous deux ou aucun. |
| Lancer les dés | Passez un `Random\Randomizer` à `PlayByPost` : un moteur sûr en production, un moteur à graine dans les tests ; passez un `Tilttek\Dice\DiceRoller` construit avec d'autres bornes ou des dés personnalisés. |
| Notifier la table | Lisez `Post::$silent`, `Post::$kind` et `Post::$recipients` après `post()` : un message silencieux ne notifie personne, un chuchotement seulement ses destinataires et le meneur. |
| Archiver les scènes tranquilles | Lancez `archiveQuiet()` selon un horaire, une fois par jour par exemple. |
| Relancer les joueurs en retard | Lisez `pace()` selon un horaire, et relancez ceux dont `late` est vrai. |
| Montrer une fiche | Reliez `Post::$character`, l'identifiant de la fiche du personnage, aux fiches de l'application. |
