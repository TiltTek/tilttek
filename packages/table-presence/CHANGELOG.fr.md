<!-- phil-dev source-sha256=5e3836149a71c5b8fc00eeb3a45c581bc8daf2d36113e9e1e3b537599d34b664 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/table-presence` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Corrigé

- Une pause et le délai d'une connexion durent le temps prévu autour d'un changement d'heure, quand l'horloge est dans
  un fuseau qui en a un : l'écart était d'une heure.

## 0.2.0-alpha - 2026-12-18

`View\PresenceView` perd `$version`, et son `toArray()` la clé `version`.

### Sécurité

- `Presence::view()` donnait la version de la table, que chaque battement augmente, y compris ceux d'un membre caché à
  l'observateur ou qui l'a bloqué : un observateur qui la voyait monter sans que rien de ce qu'on lui montrait ne change
  savait que ce membre était là. La vue ne contient plus de version ; une page qui doit déceler un changement compare
  les vues elles-mêmes (audit T-73).

## 0.1.0-alpha - 2026-11-29

### Ajouté

- `Table`, `Member`, `Connection` et `PresencePolicy` : une table de 1 à 40 membres en ordre, chacun avec un rôle —
  maître de jeu, assistant, joueur ou observateur —, qui le voit, ce qu'il dit de lui-même et quand il pense revenir
  d'une pause, jusqu'à 16 connexions avec leur dernier battement, leur dernier contact et si la table a appris leur
  arrivée ; un délai d'expiration des battements de 5 à 600 secondes, un délai de grâce de 0 à 600 secondes et de 1 à 16
  connexions gardées par membre, bornés et vérifiés.
- `Presence` : une table ouverte avec ses membres et son statut, lue d'une horloge PSR-20 ; elle ne garde aucun état
  entre les appels.
- `Presence::admit()` et `remove()` : un membre admis en dernier, ou retiré avec sa présence, jamais le dernier.
- `Presence::connect()` et `disconnect()` : une connexion comptée vivante à chaque battement, celle vue le plus
  longtemps auparavant abandonnée au-delà du maximum de connexions, le membre compté une fois d'un onglet à l'autre et
  annoncé arrivé une fois par séjour, gardé pendant le délai de grâce après la fermeture de sa dernière connexion.
- `Presence::sweep()` : les connexions au-delà de leur délai d'expiration abandonnées et les membres dont le délai de
  grâce est écoulé annoncés partis, de nouveau là à leur séjour suivant ; un balayage où rien n'est écoulé ne garde
  rien.
- `Presence::setAvailability()` : ici, absent, ou en pause avec 1 à 240 minutes avant le retour prévu, au choix du
  membre.
- `Presence::setVisibility()` et `Contract\BlockList` : un membre montré à la table, au maître de jeu et aux
  assistants, ou à personne, et hors ligne pour qui il a bloqué, jamais montré comme caché.
- `Presence::setStatus()` : la table en rassemblement, en jeu, en suspens ou en pause, avec une étiquette d'au plus 80
  caractères sans caractère de contrôle ni de format.
- `Presence::forget()` et `close()` : la présence d'un membre effacée, son rôle et sa visibilité gardés, et la table
  fermée avec toutes les présences effacées, sans plus rien changer.
- `Presence::view()`, `View\PresenceView` et `View\MemberPresence` : l'état de chaque membre tel qu'un membre de la table
  peut le voir, les secondes avant un retour de pause, les connexions vivantes de l'observateur, les membres présents,
  jamais le moment d'une dernière connexion ; `Presence::online()` pour les règles propres du serveur.
- Les événements `TableOpened`, `MemberAdmitted`, `MemberArrived`, `MemberLeft`, `AvailabilityChanged`,
  `VisibilityChanged`, `PresenceForgotten`, `MemberRemoved`, `TableStatusChanged` et `TableClosed`, par identifiants
  seulement, annoncés une fois à un `Contract\PresenceObserver`.
- `Contract\PresenceStore`, gardé à une version, et `Store\InMemoryPresenceStore` pour les tests.
- Les exceptions `InvalidPresence`, `PresenceRefused`, `PresenceNotFound` et `PresenceConflict`, sous
  `PresenceException`.
- Un banc d'essai de la vue et du balayage d'une table pleine, et de 1 000 battements.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
