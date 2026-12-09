<!-- phil-dev source-sha256=4e6a2ff6a64a0cea50275d0eca2b08af294ec8adf15d18d78313d2b5728978b6 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Stocker les modèles | Garder les formes que `TemplateCodec` écrit, et les relire avec lui. |
| Garder les images | Stocker les fichiers dans l'application, et donner à un modèle l'identifiant ou l'adresse de chacune. |
| Cadrer un recadrage à l'écran | Mesurer l'image avec `TokenMaker::dimensions()`, puis traduire les glissements et les zooms du pointeur en `moveBy()` et `zoom()`. |
| Tirer deux fois les mêmes images d'un modèle | Donner à `Template::pick()` un `Random\Randomizer` construit sur un moteur à graine. |
| Peindre un jeton avec une autre bibliothèque | Lire `Template::layout()` et peindre ses segments par-dessus le recadrage mis à l'échelle. |
| Donner à un jeton la taille d'une carte de tilttek/grid | Passer les pixels d'une case de la carte comme `pixelsPerSquare`. |
| Cadrer un portrait de personnage | Utiliser le même `Crop` avec un modèle carré sans anneau. |
