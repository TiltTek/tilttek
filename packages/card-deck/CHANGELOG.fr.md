<!-- phil-dev source-sha256=48d8fc1e81759f39bbfe56a31043fd6eada424bc2ba4437988540812d55cbce6 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/card-deck` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Modifié

- `CardTable` prend un `Contract\GestureAccess` comme deuxième argument, obligatoire : les règles du jeu de
  l'application, qui disent qui peut jouer quel geste.
- `CardTable::play()` prend le joueur qui demande le geste comme quatrième argument, obligatoire, null pour la table
  elle-même. Le journal ne garde aucun acteur : les parties déjà enregistrées se rejouent telles quelles.

### Sécurité

- `CardTable::play()` consulte les règles du jeu avant d'appliquer un geste, et refuse avec
  `Exception\ForbiddenGesture` : elle enregistrait n'importe quel geste sans demander qui le jouait, et une application
  qui oubliait de vérifier laissait un joueur piger pour un autre ou défausser de sa main (audit C28).
- Exige `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `CardId`, `PlayerId`, `GameId` et `Face` : des noms opaques de 1 à 64 lettres, chiffres, points, traits de
  soulignement et traits d'union ASCII.
- `Card`, `Deck` et `StandardDeck` : des cartes avec une identité distincte de leurs 1 à 16 faces et de leur dos, des
  paquets de 1 à 1 024 cartes dans leur ordre déclaré, écrits dans des tableaux et relus, et le paquet de 52 cartes aux
  enseignes françaises avec autant de jokers que demandé.
- `ZoneId` et `ZoneKind` : la pioche, la défausse, la table, les mains des joueurs et des piles nommées, écrites comme
  texte et relues ; au plus 256 zones dans une partie.
- Les gestes `Shuffle`, `Draw` — du dessus, du dessous ou au hasard —, `Deal` face cachée ou face visible, `Discard`,
  `Flip`, `TurnFace`, `Move` et `Collect`, écrits dans des tableaux, et `GestureCodec`, qui les relit.
- `DeckState` : l'état d'une partie, chaque carte dans une seule zone ; un début qui mélange le paquet à partir du
  nombre 0 du germe, distinct d'un `Shuffle` pendant la partie ; des gestes qui laissent l'état tel qu'il était quand
  ils sont refusés ; une zone vide distincte d'une zone de jokers ; la relecture d'un journal et l'empreinte d'un état.
- `Shuffler` : le mélange de Fisher-Yates sur le générateur aléatoire d'un germe de `tilttek/dice` ; des tirages au
  hasard à partir des nombres qui suivent.
- `View\PlayerView`, `View\ZoneView` et `View\SeenCard` : ce qu'un joueur ou un spectateur peut voir — sa main, les
  cartes face visible et le nombre de cartes de chaque zone, jamais l'ordre de la pioche ni une carte cachée.
- `CardTable`, `GameRecord` et `Reveal` : ouvrir une partie et publier l'engagement envers son germe, la lancer avec le
  germe des joueurs, jouer des gestes contre une version, la voir, la terminer et publier ce dont chacun a besoin pour
  la vérifier, avec au plus 10 000 gestes par partie.
- `Contract\GameStore` et `Store\InMemoryGameStore` : le port du stockage, écrit par-dessus la version précédente
  seulement, et le stockage en mémoire pour les tests.
- Des exceptions sous une seule interface `CardDeckException` : `InvalidDefinition`, `IllegalGesture`, `UnknownGame` et
  `ConcurrentChange`.
- Des tests de propriétés sur des parties aléatoires, une cible de fuzzing du codec des gestes et un banc d'essai de la
  relecture.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
