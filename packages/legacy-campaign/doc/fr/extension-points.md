<!-- phil-dev source-sha256=7989f717eda4414dc60c9d6b06a34771ffd03de011805df52e9cd6df868477f5 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder la campagne | Implémentez `Contract\LegacyCampaignStoreInterface` ; le service vérifie chaque règle avant d'écrire. Le magasin refuse un identifiant déjà pris, `append()` un lot qui ne suit pas le dernier changement gardé, et `restore()` une campagne commencée ; ces deux derniers gardent tout ou rien. Il distingue la casse des identifiants, et prend un à la fois les ajouts à une même campagne : au-delà d'une borne, un export ne se relit plus. `Condition::fromArray()` relit une condition gardée. |
| Nommer les sortes et les autocollants | Choisissez vos slugs, et traduisez chacun dans l'application. |
| Choisir qui lit une page | Passez `Perspective::GameMaster` ou `Perspective::Players` à `sheet()`, `journal()` ou `export()`. |
| Réagir à une ouverture | Lisez les changements que rendent `unlock()`, `destroy()`, `mark()`, `open()` et `startNextWeek()` : un `EnvelopeOpened` parmi eux est le moment de montrer son contenu. |
| En garder une copie ailleurs | Gardez le JSON d'`export()` ; son `format` dit quelle forme il a. `CampaignExport::read()` et `restore()` ramènent celui du meneur. |
