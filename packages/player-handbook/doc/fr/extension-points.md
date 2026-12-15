<!-- phil-dev source-sha256=7d3ea4feab87a26417e36a104e5cc56e5deb2adcd4d12a923005331d33512518 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les manuels | Implémentez `Contract\HandbookStoreInterface` ; le service vérifie chaque règle avant d'écrire, `saveEdition()` refuse une édition dont le numéro ne suit pas la dernière gardée, et `forgetReader()` n'oublie que la dernière lecture du joueur. |
| Construire les sections | Lisez les règles maison, les pages révélées, les options de personnage et les outils de sécurité de la table, et construisez une `Section` de chacun, avec la même clé d'une édition à l'autre. |
| Rendre le manuel | Rendez les sections d'une `PlayerView` en page, ou passez-les à phil/paged-media pour un PDF, avec `attributions()` comme page des crédits. |
| Décider qui publie | Vérifiez-le dans l'application avant `publish()` ; l'édition consigne qui l'a fait. |
