<!-- phil-dev source-sha256=1576fd2c8ff88f04e003010e3012efae627e34d90588404992bddd43a0538930 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/west-marches` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `GameMaster` : un membre du groupe de meneurs, actif ou retiré.
- `Character` et `CharacterStatus` : un personnage du registre, son joueur, son niveau, son or et son état, enregistré
  par-dessus la révision lue.
- `Outing`, `OutingStatus` et `Signup` : une sortie proposée, prévue, jouée ou annulée, et son groupe, chaque
  personnage avec le joueur qui le jouait alors.
- Une plage de niveaux conseillée sur une `Outing`, `minLevel` et `maxLevel`, qui ne refuse aucune inscription ;
  `Outing::suits()` dit si un niveau est dans la plage.
- Une liste d'attente de 50 personnages au plus sur une sortie au groupe complet : `joinWaitingList()`,
  `leaveWaitingList()`, `waitingList()`, qui donne chaque `WaitingCharacter` avec la dernière sortie de son joueur, et
  `admit()`, par le meneur. `signUp()` est refusé tant que d'autres attendent.
- `GameMasterRewards` et `WestMarches::rewards()` : l'or et les niveaux donnés par chaque meneur, au total et par
  personnage.
- `CharacterOutcome` et `OutingReport` : ce que chaque personnage rapporte, les régions trouvées et les notes que les
  joueurs ne lisent pas.
- Les textes de plusieurs lignes acceptent les sauts de ligne d'un navigateur : un `"\r\n"` est gardé comme `"\n"`.
- `Region` et `MapRegion` : la carte commune, préparée par les meneurs et découverte par les sorties.
- `GameMasterLoad` et `Perspective`.
- `WestMarches` : ajouter et retirer des meneurs ; ajouter, retirer et passer des personnages ; ajouter des régions ;
  proposer, rejoindre, quitter, prendre, passer, déplacer et annuler des sorties ; en écrire le compte rendu ; lire le
  tableau, le registre, les comptes rendus, les sorties d'un personnage, la carte et la charge du groupe ; une limite
  facultative des sorties tenues par un meneur.
- `correctCharacter()`, `correctRegion()`, `correctOuting()` et `correctReport()` : un meneur actif corrige un nom, une
  région, une sortie ou un compte rendu, en donnant la révision qu'il a lue ; l'or, les niveaux, les morts et les
  régions trouvées déjà comptés ne bougent jamais.
- `Contract\WestMarchesStoreInterface`, qui n'enregistre un personnage, une sortie, une région ou un compte rendu que
  par-dessus la révision lue, une inscription avec sa sortie et son personnage, et un compte rendu tout ou rien, et
  `Store\InMemoryWestMarchesStore`.
- `Exception\WestMarchesExceptionInterface`, `Exception\InvalidWestMarches`, `Exception\MarchesConflict`,
  `Exception\NotAGameMaster`, `Exception\OutingNotFound`, `Exception\CharacterNotFound` et
  `Exception\RegionNotFound`.
- Une cible de fuzz, `marches`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
