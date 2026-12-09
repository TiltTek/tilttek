<!-- phil-dev source-sha256=0e324dd4be04b11b513a7d9f3d158d673e4c4493008b65690e90d479b8042c14 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Garder les projets et les réserves | Garder les formes qu'écrit `ProgressCodec`, et les relire avec lui. |
| Garder les photos | Ranger les fichiers dans l'application, et donner à chaque `Photo` l'identifiant ou l'adresse de son envoi. |
| Dire qui est un ami | Passer `friend: true` à `Project::isVisibleTo()` quand l'application dit que le visiteur est un ami de l'auteur. |
| Lire la convention dans phil/convention-bundle | Construire une `Target` depuis l'événement : son identifiant, son nom, l'instant où il ouvre. |
| Inscrire le costume à un concours | Inscrire une inscription avec tilttek/cosplay-contest, puis donner son identifiant à `withContestEntry()`. |
| Montrer la confection à un jury | Passer `Project::buildPhotos()` aux écrans du jury. |
