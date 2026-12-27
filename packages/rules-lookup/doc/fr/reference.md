<!-- phil-dev source-sha256=b749a57f49527042e1b14560f283bcefdf5958abba0327605c8a1e3614270538 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Rule` | Une règle : identifiant, titres et textes par locale, catégorie, renvois et source |
| `RuleId` | L'identifiant d'une règle : système, clé et version, écrit `system@version:key` |
| `RuleQuery` | Une recherche : mots normalisés, locale, système, version, catégorie et page |
| `RuleMatch` | Une règle qu'un dépôt a trouvée, avec son score |
| `RuleMatches` | Une page de correspondances, leur total, et les mots proches cherchés quand rien ne répondait tel quel |
| `RuleHit` | Une règle comme un lecteur la voit dans les résultats, avec la mention de sa source et un extrait de son texte |
| `ExcerptPart` | Un morceau d'extrait, en texte brut, marqué ou non |
| `SearchResults` | Une page de résultats, s'ils sont approximatifs, et les mentions de ses sources en texte ou en HTML |
| `RulesLookup` | Cherche, trouve une règle par son identifiant, et suit les renvois dans les deux sens |
| `RulesFromSystem` | Les règles d'un système de `tilttek/rpg-systems` |
| `Contract\RuleStore` | Le port du dépôt : lire, chercher, et les règles qui renvoient à une règle |
| `Store\InMemoryRuleStore` | Le dépôt en mémoire, indexé une fois, jamais modifié |
| `Message\ReindexRules` | Le message d'un système dont les règles ont changé, avec sa clé et sa version |
| `Exception\RulesLookupException` et ses deux exceptions | [Exceptions](exceptions.md) |
