<!-- phil-dev source-sha256=94f79331b1bde31339930ad2c36d6da55d6f46f6356b5ac6c107a6fac9499f62 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Garder les inscriptions et l'ordre de passage | Garder les formes qu'écrit `ContestCodec`, et les relire avec lui. |
| Juger avec une autre grille ou une autre politique | Passer vos critères et votre `ReviewPolicy` à `Jury::campaign()`. |
| Juger par paires | Faire tourner le vote par paires de phil/proposal-review sur la campagne de `Jury`. |
| Recueillir les votes du public | Garder les valeurs `Vote` sous une clé unique sur le badge, et les passer à `PublicVote::count()`. |
| Donner d'autres prix | Lire les classements de phil/proposal-review et le `Result` de phil/poll, et décider à partir d'eux. |
| Montrer les noms, les images, la musique | Les garder dans l'application, sous les identifiants que tiennent les inscriptions. |
