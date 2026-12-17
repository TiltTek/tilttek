<!-- phil-dev source-sha256=d2bd8cf5733bb41c1ff5c743d48020ac444daa3afbff57ea6578d5a8231bc6ec -->
# Référence

| Type | Genre | Rôle |
|---|---|---|
| `LootEntry` | `final readonly class` | Une entrée : clé, nom, image, emplacement |
| `LootTable` | `final readonly class` | Les entrées lancées avec un seul dé |
| `LootBox` | `final readonly class` | Les tables qu'un produit lance, dans l'ordre ; l'empreinte de tout ce qu'elle donne |
| `Provenance` | `final readonly class` | La source et la licence d'une table |
| `LootCatalog` | `final readonly class` | Les tables et les boîtes d'une application, par clé |
| `Reading\CatalogReader` | `final readonly class` | Un catalogue lu à partir de simples tableaux |
| `Draw\PendingDraw` | `final readonly class` | Un tirage engagé : germe secret et *nonce*, l'engagement envers une boîte ; vérifie le germe du client d'une révélation |
| `Draw\LootDrawer` | `final readonly class` | Révèle une boîte à partir d'un tirage en attente, vérifie une preuve |
| `Draw\RevealedDraw` | `final readonly class` | Un tirage révélé, son résultat et son jet ; sa preuve, récompenses et version de la boîte comprises |
| `Draw\LootResult` | `final readonly class` | Une face et une entrée par table, et leur source |
| `Draw\Pick` | `final readonly class` | La face et l'entrée d'une table |
| `Draw\DrawSource` | `enum` | `Verifiable` ou `Physical` |
| `Odds\TableOdds` | `final readonly class` | Les objets d'une table et leurs chances ; la chance du même objet deux fois |
| `Odds\ObjectOdds` | `final readonly class` | Un objet d'une table et les faces qui le donnent |
| `Odds\BoxOdds` | `final readonly class` | Ce qu'un achat de boîtes lance et ses chances de répétition |
| `Odds\TableRepeat` | `final readonly class` | Une table d'un achat : ses jets et sa chance de répétition |
| `Tier\BonusRolls` | `final readonly class` | Des jets bonus qui relèvent le palier d'une table ; leurs chances |
| `Tier\TierClimb` | `final readonly class` | Un jet relevé par des jets bonus : premier palier, bonus, palier atteint |
| `Code\ShopCode` | `final readonly class` | Un caractère par dé, écrit et lu |
| `Code\DrawText` | `final readonly class` | Les faces et les noms sur une ligne, écrits et lus |
| `Exception\LootException` | `interface` | Chaque exception de la bibliothèque |
| `Exception\InvalidLoot` | `final class` | Une définition refusée |
| `Exception\UnknownLoot` | `final class` | Une boîte ou une table que le catalogue ne contient pas |
| `Exception\InvalidCode` | `final class` | Un code de boutique ou un texte de tirage illisible |
