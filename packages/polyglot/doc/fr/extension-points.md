<!-- phil-dev source-sha256=695d4cfb531e8c11a4ccf05f7155680c0eef4c3b954db93a46fbc33f4d791cfa -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Montrer autre chose à la place d'un mot non compris | Implémentez `Obscurer` et passez-le à `Interpreter`. Ce qu'il rend atteint l'auditoire : il ne doit pas contenir le mot. |
| Traduire les rangs d'un système de jeu | Changez chaque rang en maîtrise de 0 à 100 avant d'appeler `LanguageSkills::with()`. |
| Prêter des compétences le temps d'une scène | Construisez les compétences du sort ou de l'interprète, et passez `combinedWith()` des deux à l'interprète. |
| Conserver les langues et les compétences | Gardez dans l'application les identifiants, les noms, les translittérations et les maîtrises, et reconstruisez les valeurs à partir d'eux. |
| Montrer les mots d'une langue inventée | Donnez au message sa formulation originale, ou un `Obscurer` qui tire ses mots du lexique de l'application. |
| Garder les mêmes mots d'une page à l'autre | Conservez la graine avec le message ; le tirage ne dépend de rien d'autre. |

Le tirage d'un mot — la graine, un octet nul et sa place, hachés avec xxHash32, modulo 100 — fait partie du
comportement : le changer changerait les mots qu'un personnage saisit, et le CHANGELOG le dirait.
