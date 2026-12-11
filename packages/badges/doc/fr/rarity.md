<!-- phil-dev source-sha256=175f10cbbb672b923e8c8d975131bdc0221c4b390bed9a339a5387b77497eeb9 -->
# Rareté

La rareté d'un badge est la part des membres actifs sur une période qui le détiennent : *détenu par 4,2 % des membres
actifs*. Elle n'est montrée qu'à partir de 20 membres actifs et de 5 détenteurs, pour qu'un petit site ne dise jamais
qui détient quoi ; en dessous, les comptes sont connus et la part ne l'est pas.

## Compter

L'application compte, par `Contract\Holders`, les membres distincts de son journal d'activité à partir d'un moment, et
parmi eux ceux qui détiennent un badge. Une base de données répond à chacun par une requête.

```php
use Tilttek\Badges\{Census, RarityScale};

$census = new Census($catalog, $holders, $clock, new RarityScale(
    minimumMembers: 20,
    minimumHolders: 5,
    period: 'P30D',
    labels: ['legendary' => 1, 'rare' => 10, 'uncommon' => 50],
));

$rarity = $census->rarity('ten-games');
$rarity->isShown();  // vrai à partir de 20 membres actifs et de 5 détenteurs
$rarity->percent;    // 8.3, à une décimale
$rarity->label;      // 'rare' : la plus basse borne sous laquelle est la part

$census->rarities(); // chaque badge sauf les brouillons, par code
```

Une rareté est comptée quand on la demande : garder `rarities()` en cache plutôt que compter à chaque page. Un détenteur
qui n'est plus actif sur la période ne compte ni comme membre actif ni comme détenteur ; une attribution retirée ne
compte pas. Un brouillon n'a pas de rareté ; un badge archivé garde la sienne.

## L'échelle

| Argument | Par défaut | Ce qu'il dit |
|---|---|---|
| `minimumMembers` | 20 | Le nombre de membres actifs sous lequel aucune part n'est montrée |
| `minimumHolders` | 5 | Le nombre de détenteurs sous lequel aucune part n'est montrée |
| `period` | `P30D` | La durée ISO 8601 sur laquelle un membre est actif |
| `labels` | aucun | Chaque libellé avec la part en pour cent sous laquelle il s'applique, au-dessus de 0 et au plus 100 |

`Store\InMemoryHolders` compte en mémoire, à partir d'un `InMemoryAwardStore` et de l'activité notée par `seen()`,
pour les tests et les exemples.
