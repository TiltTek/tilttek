<!-- phil-dev source-sha256=82197ac91f7ce24c27cd2dd25b9bdcc16daf5ca7b8c1db53752e8d7fb7f63bb3 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les comptes ailleurs | Faites pointer l'alias `Tilttek\PlayInsightsBundle\Application\Contract\TallyStore` vers votre service : `add()` ajoute au compte d'une clé et d'un jour, `between()` lit un type sur des jours, tous deux inclus. |
| Compter depuis une autre source | Appelez `PlayRecorder` depuis votre écouteur ou observateur. |
| Montrer les comptes autrement | Lisez `PlayInsights`, ou écrivez par-dessus une `SeriesSource` ou une `MetricSource` de `phil/reporting-bundle`. |

Un magasin à vous ne garde que la clé et le jour : ni qui a joué, ni dans quelle session.
