<!-- phil-dev source-sha256=80f6b5be5f80f92e832cfceea61e3fc7d4f70a4d2286f60676107b397388439c -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/player-knowledge` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha : `share()` ne renvoie rien.

### Sécurité

- `share()` ne renvoie rien au lieu des révélations gardées, qui laissaient de côté les personnages connaissant déjà le
  secret et disaient ainsi au joueur qui partage ce que savaient les autres. L'observateur apprend toujours les
  nouvelles révélations, et `whoKnows()` les donne (audit T-76).
- `share()` vérifie qu'on lui donne de 1 à 500 personnages avant de construire le moindre `Knower` ou de lire le
  magasin : une liste plus longue coûtait de la mémoire et du temps en proportion de sa longueur avant d'être refusée
  (audit T-94).

## 0.1.0-alpha - 2026-11-29

### Ajouté

- `Knower` et `KnowerKind` : un personnage ou un joueur par identifiant, ou tous les personnages ou tous les joueurs
  d'une campagne, y compris ceux qui se joindront plus tard ; écrit sous forme de clé, `character:wren` ou `player:*`,
  relu par `Knower::fromKey()`.
- `Secret` et `Origin` : un secret d'une campagne avec un titre de 1 à 150 caractères et l'endroit où vit son texte,
  gardé à une version ; la bibliothèque garde la référence, jamais le texte.
- `Revelation` et `Means` : un secret révélé à un connaisseur, daté, avec le membre qui l'a révélé, comment — raconté,
  découvert, document remis aux joueurs, partagé —, la séance et le personnage qui l'a partagé ; une seule par secret et
  par connaisseur, la première.
- `Perspective` : de qui une page lit le savoir — le maître de jeu, qui connaît tous les secrets ; un personnage, avec
  tous les personnages ; un joueur à la table, qui ajoute ce qu'il sait hors personnage ; un joueur sans personnage.
- `Knowledge` : jusqu'à 5 000 secrets par campagne, enregistrés, retitrés et supprimés avec leurs révélations ; un
  secret révélé à 1 à 500 connaisseurs à la fois, un connaisseur qui le savait gardant sa première révélation ; partagé
  par un personnage qui le connaît à d'autres, jamais ce que seul son joueur sait ni avec lui-même ; une révélation
  retirée ; toutes les révélations faites à un personnage ou à un joueur oubliées dans toutes les campagnes ; qui sait
  un secret, par date ; la première révélation de chaque secret qu'une perspective a appris, par date ; ce qu'un joueur
  sait hors personnage et que son personnage ignore ; un changement qui ne change rien ne garde rien et ne dit rien ;
  aucun état gardé entre les appels.
- `KnowledgeSnapshot` : ce qu'une perspective sait d'une campagne, lu une fois, consulté pour chaque entrée d'une page
  — jusqu'à 64 secrets par entrée — et filtrant les entrées dont tous les secrets sont connus, dans leur ordre.
- Les événements `SecretRecorded`, `SecretChanged`, `SecretRemoved`, `SecretRevealed`, `RevelationRetracted` et
  `KnowerForgotten`, par identifiants seulement, dits une fois à un `Contract\KnowledgeObserverInterface`.
- `Contract\KnowledgeStoreInterface`, des secrets gardés à une version et des révélations gardées toutes ou aucune, et
  `Store\InMemoryKnowledgeStore` pour les tests.
- Les exceptions `InvalidKnowledge`, `KnowledgeRefused`, `SecretNotFound` et `KnowledgeConflict`, sous
  `PlayerKnowledgeExceptionInterface`.
- Une cible de fuzzing des clés de connaisseur, et un banc d'essai d'un instantané et d'une page filtrée par lui.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
