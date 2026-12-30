<!-- phil-dev source-sha256=3f1eb7e1b3e27dbe4ea298514398dd4ce1c5fd94282ed3a1e06f3565d672a38b -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/game-night` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

### Ajouté

- `GameChooser::suggestInTime()` donne, dans un `TimedSuggestions`, les jeux qui finissent dans les minutes disponibles
  et, à part, ceux dont le catalogue ne connaît pas la durée, pour une soirée dont la fin ne bouge pas.
- `GameNight::minutesLeft()`, les minutes entières avant la fin, et l'argument `$minutes` de `Criteria::forNight()` et
  `forTable()`, qui remplace les minutes de toute la soirée.

## 0.2.0-alpha - 2026-12-29

### Ajouté

- `NightPlays::record()` prend l'identifiant de la partie, que `PlayedGame` porte dans `$id` : un formulaire envoyé deux
  fois envoie une seule partie. Un `PlayJournal` garde une seule partie par identifiant ; ceux qui sont déjà écrits
  gardent les deux tant qu'ils ne le lisent pas.
- `GameNights::addTable()` prend la table telle qu'elle a été lue, pour ne remplacer que celle-là : `NightConflict` est
  lancée quand quelqu'un d'autre l'a changée entre-temps. `Table::equals()` compare deux tables.

## 0.1.2-alpha - 2026-12-26

### Sécurité

- Exige `tilttek/game-catalog` 0.1.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Corrigé

- `GameNights` annonce à l'observateur chaque fait d'un changement, même quand il échoue sur l'un, puis lève sa première
  exception : les membres suivants qui obtenaient une place la détenaient sans en être informés.

## 0.1.1-alpha - 2026-12-18

Le contrat d'un port est précisé, le code ne change pas.

### Sécurité

- `Contract\ShelfReader` ne disait pas de qui il peut donner les jeux : un adaptateur qui lisait toutes les étagères
  laissait les suggestions, qui nomment qui peut apporter chaque jeu, révéler une collection privée. Le port précise
  désormais qu'il ne donne que les jeux des étagères que leur membre montre aux autres membres ;
  `GameShelves::bringable()` de `tilttek/game-shelf` 0.2 ne lit que celles-là (audit T-74).

## 0.1.0-alpha - 2026-11-27

### Ajouté

- `GameNight` : une soirée d'un club ou d'une boutique, quand et où, son hôte, ses tables, ses inscriptions, sa liste
  d'attente, ses jeux proposés et ses votes, vérifiée en entier à chaque changement.
- `Table` : une table et ses places, de 1 à 30, avec le jeu prévu à cette table et le membre qui l'anime.
- `Registration` : un membre inscrit, seul ou avec un invité qui prend une place, confirmé ou en attente.
- La liste d'attente, servie dans l'ordre d'inscription des membres : les places libérées vont au premier membre en
  attente dont les places conviennent, et personne ne le dépasse.
- `GameNights` : la planification, les tables, la publication, les inscriptions, les désistements qui libèrent des
  places, les places assises, le vote et l'annulation ; les inscriptions, les places et les votes ferment quand la
  soirée commence.
- Les événements `NightPublished`, `NightFull`, `NightCancelled` et `SeatOffered`, par identifiants seulement, annoncés
  une fois à un `Contract\NightObserver` ; aucun rappel n'est envoyé.
- `Choice\GameChooser` et `Choice\Criteria` : des jeux suggérés pour une table ou toute la soirée, parmi les jeux que
  les membres peuvent apporter, lus par `Contract\ShelfReader`, et ceux que garde le club ou la boutique, selon les
  joueurs et les minutes disponibles.
- `Choice\Suggestion` : un jeu suggéré, avec le choix des membres du catalogue pour ce nombre de joueurs et le nombre de
  votes sur lequel il repose, et le lien vers sa page sur BoardGameGeek.
- `Vote\VoteResult` : un vote par membre inscrit, compté et expliqué, une égalité étant laissée à l'hôte.
- `NightPlays` et `Contract\PlayJournal` : les jeux joués lors d'une soirée, envoyés au journal des parties.
- `Contract\NightStore`, gardé à une version, et `Store\InMemoryNightStore` pour les tests.
- Les exceptions `InvalidNight`, `NightRefused`, `NightConflict` et `NightNotFound`, sous `GameNightException`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
