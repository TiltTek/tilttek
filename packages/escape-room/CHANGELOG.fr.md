<!-- phil-dev source-sha256=9bdb6ba965fa1732d24bc00315de3825a0627d6472d7f9c2d65b1e20f82e64ae -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/escape-room` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Corrigé

- L'heure où la salle est prête et la fin d'une partie au temps écoulé sont justes autour d'un changement d'heure, quand
  l'horloge est dans un fuseau qui en a un : l'écart était d'une heure.

## 0.2.0-alpha - 2026-12-18

### Ajouté

- `Room::$resetSeconds`, de 0 à 14 400 : le temps qu'il faut au personnel pour remettre la salle en place après le
  départ d'une équipe. `EscapeRooms::readyAt()` dit quand la salle est prête pour l'équipe suivante, d'après la fin de
  la partie ou sa fin la plus tardive, et `Booking\Session::clashesWith()` si deux séances d'une salle en ont besoin en
  même temps.
- `Room::$choices` et `Room::choicesOf()` : les choix montrés pour une énigme à choix multiple, de 2 à 12 libellés
  distincts. `EscapeRooms::choose()` vérifie le choix retenu, refuse un choix venu d'une page qui montrait d'autres
  choix que ceux qu'offre la salle maintenant, et garde dans `Game::$choices` un `ChoiceMade` par choix : l'énigme, les
  choix montrés, celui retenu et le moment.
- `Game::toArray()` écrit le journal des choix sous `choices` ; `Game::fromArray()` relit une partie écrite sans lui
  avec un journal vide.

### Modifié

- Accepte `tilttek/puzzle-builder` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.1.

## 0.1.1-alpha - 2026-12-01

### Sécurité

- Exige `tilttek/puzzle-builder` 0.1.1-alpha, dont `Progress::fromArray()` refuse les coups qui n'ont pas pu être joués
  ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- `Room` : un scénario de `tilttek/puzzle-builder`, une durée de 60 à 86 400 secondes, les pénalités d'un indice et d'un
  saut jusqu'à une heure, des équipes de 1 à 100 joueurs ; `Room::chain()` pour des énigmes ouvertes l'une après
  l'autre, la dernière étant la finale.
- `EscapeRooms` : le compte à rebours lancé pour une équipe nommée par un identifiant stable ; les propositions, les
  indices demandés ou poussés par l'animateur, les sauts et les énigmes ouvertes, refusés pendant une pause, hors du
  temps ou une fois la partie finie ; l'évasion sur la finale ; les pauses et les reprises ; les messages et
  l'effacement de l'écran des indices ; l'expiration une fois le temps écoulé, au moment où le compte à rebours a
  atteint 0 ; l'abandon ; le consentement au classement public ; le résultat d'une équipe qui s'est évadée.
- `Game`, `GameOutcome` et `Timer` : l'état d'une partie gardé par l'application, écrit en valeurs simples en UTC et
  relu en le vérifiant contre la salle ; le temps joué dans la durée, pauses exclues, le temps qui reste, et le temps
  final avec les pénalités des indices et des sauts, jamais tiré du compte à rebours.
- `RoomGuess`, `RoomHint`, `RoomResult`, `Standing` et `Leaderboard` : le classement public d'une salle, sur
  consentement seulement, par temps final, indices et évasion, les égalités partageant une position, de 1 à 1 000
  places.
- `Booking\Session`, `Booking\SessionMode`, `Booking\SeatBooking`, `Booking\SessionBooker` et `Booking\BookingRefusal` :
  des séances privées pour un seul groupe et des séances partagées par places, les règles de la salle vérifiées avant
  que les réservations retiennent la réservation, chaque refus avec sa raison, ceux des réservations compris — fermé,
  trop tôt, trop loin à l'avance, hors horaire ; un groupe nommé par une adresse courriel refusé.
- `Contract\SessionReservations`, dont `reserve()` donne le refus des réservations ou null, avec
  `Store\InMemorySessionReservations`.
- `Reservation\BookableSessionReservations` : les réservations sur `phil/reservation` (suggéré), une salle étant un
  `Bookable` dont la capacité est sa plus grande équipe et une séance un intervalle de celui-ci, une réservation privée
  prenant toute la capacité, les violations du `Bookable` dites comme des refus ; `Reservation\Contract\RoomBookables`
  pour les heures d'ouverture et les règles de chaque salle ; `Contract\SeatLedger`, qui décide et écrit sous un seul
  verrou par séance, avec `Store\InMemorySeatLedger`.
- `EscapeRooms::ERASED_KIND` : une équipe, un groupe ou un animateur du type `erased` donné par l'appelant refusé avec
  `InvalidRoom::erased()` ; seul un effacement en écrit un.
- `Event\GameStarted`, `Event\GamePaused`, `Event\GameResumed`, `Event\HintRequested`, `Event\HintPushed`,
  `Event\PuzzleSkipped`, `Event\ScreenMessageSent`, `Event\ScreenCleared`, `Event\GameFinished`, `Event\ConsentChanged`
  et `Event\SeatsBooked`, distribués par PSR-14.
- `Exception\EscapeRoomException`, avec `InvalidRoom`, `GameRefused` et `BookingRefused`.
- Une cible de fuzzing pour les parties enregistrées, et des bancs d'essai d'une partie de 50 énigmes et du classement
  de 10 000 résultats.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
