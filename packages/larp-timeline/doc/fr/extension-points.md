<!-- phil-dev source-sha256=e94d9e61a8d52500d0bf35768add2e1177b7009ff9a15977776938a561bf9cec -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Dater le monde dans son propre calendrier | Passez le `Calendar` de `tilttek/fantasy-calendar` que l'application définit. |
| Garder une ligne du temps | Gardez la forme qu'écrit `TimelineCodec::toArray()`, et relisez-la avec `fromArray()`. |
| Nommer les audiences | Choisissez les clés — factions, guildes, personnages — et donnez à chaque joueur les siennes dans `Viewer::player()`. |
| Lier les entrées aux intrigues et aux personnages | Choisissez les genres et les identifiants de `Link`. |
| Révéler à l'heure | Lancez une tâche à `TimelineReader::nextReveal()` et avertissez les joueurs de ce que donne `revealedSince()`. |
| Dessiner la frise | Lisez les rangées et les drapeaux de `Layout::of()`. |
