<!-- phil-dev source-sha256=3fae7ef8cda75159b596044310a3d7ab3278c9b5f007424d1762a6b4b0686228 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Déclarer la fiche d'un jeu | Construire son `SheetTemplate` à partir de `Section` et de `Field`, et le garder avec `TemplateCodec`. |
| Changer la fiche | Construire la version suivante, puis passer chaque personnage par `rebasedOn()` et montrer les valeurs mises de côté. |
| Garder les personnages | Garder la forme qu'écrit `CharacterCodec::toArray()`, et la relire avec `fromArray()` ou `rebase()`. |
| Imprimer dans la langue du jeu | Passer à `HtmlSheets` les `Words` de cette langue ; les libellés sont ceux du gabarit. |
| Trier dans l'ordre alphabétique d'une langue | Passer sa langue à `Batch::collatedIn()` ou à `CareRoster::draw()`. |
| Assembler une fiche depuis d'autres sources | Implémenter `Contract\Appendix`, ou passer `PlotAppendix` de tilttek/larp-plots, à `Batch::withAppendices()`. |
| Donner leurs notes à la cuisine et à l'équipe de sécurité | Implémenter `Contract\CareNotes` sur le magasin chiffré du site, et tirer une `CareRoster` pour le responsable que le site a authentifié. |
| Garder un CV de GNiste | Garder la forme qu'écrit `PlayHistoryCodec::toArray()`, et demander `readBy()` avec le `Reader` de la session. |
| Imprimer autrement | Lire les valeurs `Group`, `Sheet`, `SheetSection` et `Line` d'un `Batch`, et les écrire à sa façon. |
| Produire le PDF | Passer le fragment de `HtmlSheets` et son `css()` à phil/paged-media ou à un autre outil HTML vers PDF. |
