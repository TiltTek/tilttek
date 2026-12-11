<!-- phil-dev source-sha256=a4cb74396ecac30ee8e931183ba5a1239ae574e3cbc891a19e089d4c5460c616 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/minis-tracker` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-15

### Ajouté

- `Stage` : les cinq étapes d'une figurine, de sa grappe à son socle.
- `Progress` : les figurines à chaque étape, la part peinte et la part du travail fait.
- `Miniature` : des figurines achetées ensemble, où chacune en est, leur armée et leurs recettes par identifiant, si
  elles sont partagées.
- `Photo` : une photo d'une figurine à une étape, où l'application la garde et qui l'a prise.
- `StageChange` : des figurines passées d'une étape à une autre un jour donné, et les figurines qu'il amène à une étape.
- `MinisTracker` : ajouter, avancer ou reculer, relier, partager et retirer des figurines, par leur propriétaire
  seulement ; ajouter et retirer des photos ; lire une collection comme le propriétaire ou un autre membre le peut, son
  progrès, son historique et les figurines amenées à une étape dans un mois.
- `Contract\MinisStoreInterface`, qui enregistre une figurine seulement par-dessus la révision lue, et
  `Store\InMemoryMinisStore`.
- `Exception\MinisExceptionInterface`, `Exception\InvalidMiniature`, `Exception\MinisConflict`,
  `Exception\NotAllowed`, `Exception\MiniatureNotFound` et `Exception\PhotoNotFound`.
- Une cible de fuzz, `collection`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
