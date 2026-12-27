<!-- phil-dev source-sha256=525d84341b746b2a5994add3a527fcfb7d606b525346024a2bb74d344ed9c34e -->
# Exceptions

Le bundle lance les exceptions de la bibliothèque (consultez sa documentation), ainsi que :

| Lancée | Quand |
|---|---|
| `InvalidConfigurationException` | Une option sort de ses valeurs : un dépôt ou un catalogue inconnu, un nom vide, une durée de vie d'offre qui n'est pas une durée ISO 8601 non nulle, des quêtes configurées avec `catalog: doctrine` |
| `InvalidQuest` à la compilation | Une quête configurée, une récurrence ou le fuseau horaire est refusé, avec le message de la bibliothèque |
| `InvalidQuest` venant de `DbalCatalog` | Une définition de la table n'est pas du JSON ou pas une liste de valeurs, ou un enregistrement ou un retrait briserait une chaîne |
| `IdentifierTaken` | MySQL ou MariaDB doit garder un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé sous la même clé ; une projection le journalise et continue |
| `UnexpectedValueException` | Une ligne contient une valeur du mauvais type |
