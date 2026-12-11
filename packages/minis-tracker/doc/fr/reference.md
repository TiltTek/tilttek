<!-- phil-dev source-sha256=d78b333da32bac687ccc507c91a768792288f29a0bd9ee14bd8781186a5c9c09 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Stage` | En grappe, montée, sous-couchée, peinte ou soclée : `step()`, `isPainted()`, `last()`. |
| `Progress` | Les figurines à chaque étape : `count()`, `painted()`, `percentPainted()`, `percentDone()`, `plus()`, `moved()`. |
| `Miniature` | Des figurines achetées ensemble, où chacune en est, leur armée et leurs recettes, si elles sont partagées : `saved()`, `withProgress()`, `linkedTo()`, `sharedAs()`, `isSeenBy()`. |
| `Photo` | Une photo d'une entrée à une étape : où l'image est gardée, et qui l'a prise. |
| `StageChange` | Des figurines passées d'une étape à une autre un jour donné : `reaching()`. |
| `MinisTracker` | Le service : `add()`, `miniature()`, `collection()`, `progress()`, `move()`, `link()`, `share()`, `remove()`, `addPhoto()`, `photos()`, `removePhoto()`, `history()`, `reached()`. |
| `Contract\MinisStoreInterface` | Garde les entrées, leurs photos et leur historique. |
| `Store\InMemoryMinisStore` | Le magasin des tests. |
| `Exception\MinisExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidMiniature` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\MinisConflict` | Un changement que la collection ne peut pas prendre. |
| `Exception\NotAllowed` | Un membre qui ne peut pas faire ceci. |
| `Exception\MiniatureNotFound` | Aucune entrée, ou aucune que le membre peut voir. |
| `Exception\PhotoNotFound` | Aucune photo, ou aucune que le membre peut voir. |
