<!-- phil-dev source-sha256=6edef8f094eb5876092c8b4cf896652128dfd32bd73e4e5a73976a8a7ba52eb9 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les mystères et les soirées | Implémentez `Contract\MysteryStoreInterface` ; le service vérifie chaque règle avant d'écrire, et `saveParty()` refuse une soirée qui ne suit pas la révision gardée. |
| Ajouter des énigmes à la soirée | Passez des objets `Puzzle` de tilttek/puzzle-builder à `Mystery`, et faites jouer `Mystery::$scenario` par le `PuzzleEngine` de puzzle-builder ; l'identifiant `accusation` est celui de la finale. |
| Faire passer l'accusation par puzzle-builder | Ouvrez l'énigme `accusation` du scénario comme hôte, et passez-lui la proposition d'`Accusation::guess()`. |
| Distribuer les rôles autrement | Appelez `cast()` avec les rôles choisis par tout autre moyen ; `suggest()` n'écrit rien. |
