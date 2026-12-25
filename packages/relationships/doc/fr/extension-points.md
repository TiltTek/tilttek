<!-- phil-dev source-sha256=7e180970879d89a0fb80ed2a3b61a67d751cdcfc2a90932e1ac6cc40d0a4d8d4 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les personnages et les liens | Implémentez `Contract\RelationshipStoreInterface` ; le service vérifie chaque règle avant d'écrire, et le magasin refuse encore ce que quelqu'un d'autre a changé depuis. |
| Nommer les attitudes | Choisissez vos étiquettes, et traduisez chacune par son slug dans l'application. |
| Cacher un personnage ou un lien | Enregistrez un secret dans tilttek/player-knowledge, et nommez-le dans les secrets du personnage ou du lien. |
| Choisir qui lit une page | Passez le `KnowledgeSnapshot` de la perspective que la page montre : meneur, personnage, joueur à la table. |
| Dessiner le graphe | Passez `Graph::elements()`, ou son JSON, à Cytoscape.js ou à une autre bibliothèque, depuis un contrôleur Stimulus. |
| Donner ses manières à un PNJ | Lisez `Relationships::attitude()` avant une scène. |
| Ranger après un retrait | Lisez les liens que `removeParty()` rend. |

## Écrire un magasin

Un magasin relit un lien avec `Relationship::fromHistory()`. Certaines de ses écritures tiennent une promesse que deux
écritures à la fois casseraient : faites de chacune une transaction.

- `addRelationship()` refuse un lien qu'un autre exclut, comme le dit `Relationship::excludes()`. Dans une base de
  données, gardez une ligne pour chaque sens où un lien est ressenti, une pour un lien orienté et deux pour un lien
  réciproque, unique selon ses deux personnages, dans l'ordre.
- `addRelationship()` refuse un lien dont un bout a disparu, ou est maintenant un personnage d'une autre campagne : une
  clé étrangère vers l'identifiant et la campagne des personnages y veille.
- `addParty()` garde le personnage à la version 1, et `saveParty()` à la version qui suit celle donnée. `saveParty()`
  refuse un personnage que sa campagne ne tient pas, et un personnage gardé à une autre version : nommez l'identifiant,
  la campagne et la version dans la mise à jour, et quand elle ne change aucune ligne, lisez le personnage pour savoir
  lequel des deux c'est.
- `saveRelationship()` refuse un lien qui n'est pas celui qui est gardé avec exactement un changement de plus :
  verrouillez le lien, lisez-le, et demandez à `Relationship::follows()`. Une clé unique sur le lien et le numéro du
  changement ne suffit pas : le lien peut avoir pris fin, et un nouveau avoir pris son identifiant.
- `saveSecrets()` remplace les secrets du lien qui est gardé, pas ceux du lien donné : verrouillez le lien, lisez-le,
  demandez à `Relationship::isSameLinkAs()`, et ne touchez pas à son historique, même à un changement noté depuis la
  lecture de la page.
- `deleteParty()` efface le personnage et ses liens, tout ou rien, et rend ces liens : verrouillez le personnage,
  puis ses liens, avant de les lire, sinon un lien commencé ou changé entre-temps est effacé sans être rendu tel qu'il
  était.
- `deleteRelationship()` rend le lien tel qu'il a été effacé, null quand il n'y en a pas : verrouillez le lien avant de
  le lire.

Comparez les identifiants octet par octet : `Wren` et `wren` sont deux personnages. Gardez les dates à la microseconde,
sinon deux changements de la même seconde peuvent se lire comme un seul moment. Gardez les secrets d'un
lien dans leur ordre : `Relationship::follows()` et `isSameLinkAs()` les comparent comme une liste, et refusent toute
écriture d'un lien dont les secrets reviennent dans un autre.

Dans le monodépôt, `tests/Unit/Store/RelationshipStoreContractTestCase.php` tient ces promesses en tests, quel que soit
le magasin : étendez-la, et donnez-lui un magasin vide.
