<!-- phil-dev source-sha256=65a3d9e405ebc97800c3f496d5f7691579570ec0ad236be4122eb90a8f088c58 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Lire une campagne là où elle est gardée | Implémentez `Contract\CampaignSource` sur le journal des parties, le planificateur, la progression et les dés de l'application ; ne fournissez que ce qui tombe dans la période. |
| Fusionner deux sources de séances | Fournissez les séances des deux sous les mêmes identifiants : une séance fournie deux fois compte une fois, telle que fournie la première, alors fournissez d'abord la source la plus complète. |
| Borner une demande | Passez à `CampaignStatistics` une borne plus basse que 10 000, et montrez `truncated` au lecteur. |
| Bâtir le bilan d'une campagne | Lisez `milestonesOf(MilestoneKind::Highlight)` et les autres étapes, dans leur ordre. |
| Montrer à un joueur sa chance | Appelez `luckOf()` avec le membre connecté comme celui qui regarde et comme joueur ; jamais avec quelqu'un d'autre qui regarde. |
| Traduire les chiffres | Formatez les nombres, les dates et les taux dans l'application, selon la langue du lecteur. |
