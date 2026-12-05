<!-- phil-dev source-sha256=3006dcbc5d176726601535815929a2a17ff6374791d266028bde4fadb1152744 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les modifier, et son CHANGELOG explique comment.

| Pour | Faites |
|---|---|
| Garder les pièces et les points | Passez le `Ledger` de `tilttek/points` qu'emploie l'application : en mémoire, Doctrine, ou le vôtre. |
| Réagir à un mouvement, une promesse acceptée, un don reçu | Écoutez `CoinsMoved`, `PledgeAccepted` et `DonationReceived` sur le répartiteur PSR-14. |
| Garder les besoins et les promesses | Gardez la forme qu'écrit `toArray()` et relisez-la avec `fromArray()`. |
| Afficher les pièces | Lisez `Coins::toArray()` depuis `purse()` ou `CoinSystem::split()`. |
