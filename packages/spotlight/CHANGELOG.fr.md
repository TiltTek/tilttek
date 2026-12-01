<!-- phil-dev source-sha256=5767f91fa16abf536751ba20aa63d90ab6cfb9c939a786a4480310440f09e91f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/spotlight` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-11-29

### Ajouté

- `Table`, `PlayerShare`, `Visibility` et `FairnessPolicy` : une table de 1 à 20 joueurs dans l'ordre des sièges,
  chacun avec le temps qu'il a tenu la scène, ses scènes, la fin de sa dernière scène et depuis quand il attend, les
  comptes pour le meneur de jeu ou pour toute la table, et un joueur en retard sous une fraction de la part équitable
  après une période de chauffe, bornés et vérifiés.
- `Spotlight` : une table ouverte sans que personne tienne la scène, lue d'une horloge PSR-20 ; il ne garde aucun état
  entre les appels.
- `Spotlight::give()` et `release()` : la scène donnée à un joueur ou reprise, la scène en cours comptée.
- `Spotlight::giveNext()` : la scène à la première main levée, sinon au joueur qui l'a tenue le moins, celui qui attend
  depuis le plus longtemps après sa dernière scène à temps égal, le premier dans l'ordre des sièges à attentes égales.
- `Spotlight::raiseHand()` et `lowerHand()` : la file des mains levées, premier arrivé en premier, un joueur à qui l'on
  donne la scène sorti de la file.
- `Spotlight::pause()` et `resume()` : le compte arrêté et relancé, une scène donnée en pause commençant en pause.
- `Spotlight::join()`, `leave()` et `close()` : un joueur assis en dernier ou parti avec son compte, et la table
  fermée, qui ne change plus.
- `View\SpotlightView` et `View\PlayerSpotlight` : le temps, les scènes, la part en points de base, la place dans la
  file, l'attente, le temps depuis la dernière scène et le retard de chaque joueur, le prochain joueur, en données
  simples pour le meneur de jeu, et sans les comptes pour une table qui ne les voit pas.
- Les événements `TableOpened`, `SceneGiven`, `SceneEnded`, `HandRaised`, `HandLowered`, `SpotlightPaused`,
  `SpotlightResumed`, `PlayerJoined`, `PlayerLeft` et `TableClosed`, par identifiants seulement, annoncés une fois à un
  `Contract\SpotlightObserver`.
- `Contract\TableStore`, gardé à une version, et `Store\InMemoryTableStore` pour les tests.
- Les exceptions `InvalidSpotlight`, `SpotlightRefused`, `SpotlightNotFound` et `SpotlightConflict`, sous
  `SpotlightException`.
- Un banc d'essai de la vue d'une table pleine et de 1 000 scènes passées.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
