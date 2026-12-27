<!-- phil-dev source-sha256=a040a02de7138a691d62b94ba980684d6f892fd496f5eb26ae4bd571127858dd -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/murder-mystery` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

### Ajouté

- `MurderMystery::castLate()` donne à un retardataire un personnage facultatif que personne ne joue, entre le premier
  tour et le dénouement.
- `MurderMystery::replace()` et `Party::withReplacement()` donnent à un nouveau venu le rôle d'un invité parti. Le
  nouveau venu ne lit que le livret et les indices de ce rôle ; l'invité parti ne voit plus la soirée, et son accusation
  part avec lui.
- `HostGuide`, `Mystery::$guide` et `MurderMystery::guide()` : une ouverture à lire à voix haute et un guide pour chaque
  tour, que seul l'hôte lit. Il ne contient ni la solution, ni les livrets, ni les indices, pour pouvoir s'imprimer.

## 0.2.1-alpha - 2026-12-22

### Modifié

- Exige `tilttek/puzzle-builder` 0.2, la version mineure publiée le 2026-12-18, et aucune plus ancienne.

## 0.2.0-alpha - 2026-12-16

`accuse()` renvoie une `Accusation` au lieu d'une `Party`.

### Sécurité

- `accuse()` renvoie l'accusation gardée, et non plus toute la soirée : un invité y lisait les accusations des autres
  invités, que seul l'hôte lit avant le dénouement. L'hôte les lit avec `party()` (audit T-27).

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Character` : un rôle du scénario, ce que tous les invités en savent, son livret par tour, s'il est facultatif.
- `Clue` : un indice remis à l'ouverture de son tour ou par l'hôte, à tous les invités ou à un personnage.
- `Accusation` : le coupable, et l'arme et le mobile quand le scénario les demande ; comme solution, la vérification
  tilttek/puzzle-builder des propositions, comparées en temps constant.
- `Mystery` : le scénario, vérifié comme un tout, et le scénario puzzle-builder dont la finale est l'accusation, ouverte
  par l'hôte, avec les énigmes de la soirée.
- `Party` et `PartyStage` : une soirée, de la distribution des rôles aux tours, aux accusations et au dénouement.
- `Booklet` et `Reveal` : ce qu'un joueur lit, et la solution avec qui avait vu juste.
- `MurderMystery` : prévoir une soirée ; distribuer, reprendre et proposer les rôles selon les souhaits des invités ;
  commencer, ouvrir les tours, remettre des indices ; lire un livret, les imprimer tous, lire les indices reçus ; accuser,
  révéler et lire le résultat ; chaque invité ne voit que les siens.
- `Contract\MysteryStoreInterface`, qui n'enregistre une soirée que par-dessus la révision lue, et
  `Store\InMemoryMysteryStore`.
- `Exception\MysteryExceptionInterface`, `Exception\InvalidMystery`, `Exception\MysteryConflict`,
  `Exception\NotAllowed`, `Exception\MysteryNotFound` et `Exception\PartyNotFound`.
- Une cible de fuzz, `party`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
