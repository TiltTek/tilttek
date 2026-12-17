<!-- phil-dev source-sha256=77243929653c847a6cc5d1cf277256905d76649d1f40169f70a9bacbc0b2052c -->
# Créations maison et adoption

Une création maison est un ensemble de règles maison qu'un auteur partage sur le hub pour que n'importe quelle table les
adopte. Son contenu est celui d'une version des règles d'une table dans `tilttek/table-rules` — des règles maison, des
variantes de règles d'un système de jeu, le système de jeu et une note —, avec un titre, un résumé et des étiquettes pour
la trouver, et une licence.

## Brouillons

`Draft` est ce qu'un auteur publie, vérifié avant de devenir une version :

| Partie | Bornes |
|---|---|
| Le titre | Une ligne, de 1 à 120 caractères, sans espaces aux extrémités. |
| Le résumé | Facultatif, 1 000 caractères et 20 lignes au plus ; un résumé vide n'en est pas un. |
| Les étiquettes | Jusqu'à 10 identifiants de 48 caractères au plus, chacun une fois, triés. |
| Les règles | Celles de `tilttek/table-rules` : jusqu'à 200 `Rule`, chaque identifiant une fois, leurs textes 100 000 caractères en tout. L'identifiant d'une règle compte 79 caractères au plus. |
| Les variantes et le système | Des identifiants, jusqu'à 100 variantes, chacune une fois, triées. |
| La note | Ce qui a changé depuis la dernière version, facultative. |
| La licence | Une `Licence`. |

Un brouillon contient au moins une règle ou une variante. Tout texte est de l'UTF-8 valide, sans caractères de contrôle
ni caractères qui réordonnent le texte affiché. `Draft::fromRelease()` démarre un brouillon à partir d'une version
publiée : le début d'un remix, ou de la version suivante.

## Versions

`HomebrewHub::publish()` crée la création maison avec sa version 1 quand aucune création n'a l'identifiant — un
identifiant de 48 caractères au plus — et publie sinon la version suivante. Seul son auteur la publie. Une version n'est
jamais modifiée une fois publiée ; la création prend le titre, le résumé et les étiquettes du dernier brouillon. Les
mêmes règles, variantes, système et licence que la dernière version sont refusés, quelle que soit la note ; un
changement de licence seul est une version. Une création maison contient 50 versions au plus. `HomebrewHub::release()`
en lit une, et `HomebrewHub::diff()` dit ce qui a changé entre deux, dans un sens ou dans l'autre : les règles ajoutées,
retirées, déplacées et modifiées, ligne par ligne, les variantes et le système.

## Licences

| `Licence` | Valeur | SPDX | D'autres peuvent la remixer sous |
|---|---|---|---|
| `PublicDomain` | `cc0` | `CC0-1.0` | toute licence |
| `Attribution` | `cc-by` | `CC-BY-4.0` | toute licence |
| `AttributionShareAlike` | `cc-by-sa` | `CC-BY-SA-4.0` | `cc-by-sa` seulement |
| `AttributionNonCommercial` | `cc-by-nc` | `CC-BY-NC-4.0` | `cc-by-nc`, `cc-by-nc-sa` ou `cc-by-nc-nd` |
| `AttributionNonCommercialShareAlike` | `cc-by-nc-sa` | `CC-BY-NC-SA-4.0` | `cc-by-nc-sa` seulement |
| `AttributionNoDerivatives` | `cc-by-nd` | `CC-BY-ND-4.0` | aucune |
| `AttributionNonCommercialNoDerivatives` | `cc-by-nc-nd` | `CC-BY-NC-ND-4.0` | aucune |
| `AllRightsReserved` | `all-rights-reserved` | aucun | aucune |

`Licence::permitsRemixUnder()` applique le tableau. Le hub garde la mention d'origine de chaque remix, quelle que soit la
licence ; l'application l'affiche, et lit `requiresAttribution()` pour dire qu'une licence l'exige. La licence est le
choix de l'auteur : le hub vérifie comment un remix la respecte, pas que l'auteur détient les droits.

## Remix

`HomebrewHub::remix()` fait une nouvelle création maison à partir d'une version d'une autre. Le remix garde une `Origin`
de la version dont il part — la création, la version, son auteur, son titre et sa licence tels qu'ils étaient — après
celles de la création qu'il remixe : sa `lineage` nomme l'original en premier, et `source()` la création remixée. Une
filiation mentionne 10 créations au plus : une création qui en mentionne 10 n'est pas remixée davantage.

Quelqu'un d'autre que l'auteur de la source la remixe sous une licence que la source permet, et chaque version suivante
du remix la respecte. Un auteur remixe sa propre création sous n'importe quelle licence. Une création retirée n'est pas
remixée.

## Appuis

`HomebrewHub::endorse()` enregistre qu'un membre appuie une création maison ; `withdrawEndorsement()` le reprend. Un
membre appuie une création une seule fois : appuyer de nouveau, ou retirer ce qui n'est pas donné, ne change rien et
n'informe de rien. Un auteur n'appuie pas sa propre création, une création retirée ne prend plus d'appui, et une création
en contient 10 000 au plus.

## Retrait

`HomebrewHub::retire()` retire une création maison, pour de bon, à la demande de son auteur. Une création retirée ne prend
plus de version, de remix, d'appui ni d'adoption, et une recherche la laisse de côté à moins de demander les retirées.
Les tables qui la suivent gardent la version qu'elles ont adoptée.

## Recherche

`HomebrewHub::search()` donne les créations maison qui répondent à une `HomebrewSearch`, sous forme de
`View\HomebrewCard` :

- par système de jeu de la dernière version, par étiquette et par auteur, chacun facultatif ;
- les créations retirées laissées de côté à moins que `includeRetired` soit activé ;
- `SearchOrder::MostEndorsed` — les plus appuyées d'abord, puis la dernière version la plus récente — ou
  `SearchOrder::RecentlyReleased`, puis par identifiant ;
- de 1 à 100 par page, à partir de 0 jusqu'à 10 000.

Une fiche contient l'identifiant, l'auteur, le titre, le résumé, les étiquettes, le numéro, la licence et le système de
jeu de la dernière version, les appuis, si la création est retirée, et sa filiation ; `toArray()` la donne en données
simples.

## Adoption

`Adoption::adopt()` adopte une version d'une création maison — la dernière quand aucun numéro n'est donné — dans les
règles d'une table, et la table suit la création :

- les règles de la version rejoignent celles de la table sous l'identifiant de la création, un point et le leur :
  `gritty-healing.rest`. Les règles propres de la table et celles d'autres créations restent telles quelles ;
- l'abonnement garde les identifiants des règles que la version a apportées, et seules celles-là sont remplacées ou
  retirées plus tard : une règle que la table a nommée `gritty-healing.house` elle-même, ou les règles d'une création
  `gritty-healing.extra`, restent ;
- une version qui apporte une règle de l'identifiant d'une règle que la table détient sans que l'abonnement l'ait
  apportée est refusée ;
- adopter une autre version de la même création — plus récente ou plus ancienne — met ses règles là où se trouvait la
  première règle de la version précédente, ou après les autres quand il n'en reste aucune ;
- les variantes de la version rejoignent celles de la table ; le système de jeu de la version devient celui de la table
  quand celle-ci n'en nomme aucun, et une table qui joue à un autre système de jeu est refusée ;
- la version des règles de la table est publiée avec une note qui nomme la version et la création, et chaque joueur
  l'accepte de nouveau ; quand les règles y sont déjà, rien n'est publié.

Les règles de la table et l'abonnement sont gardés dans un seul `Contract\Transactions`, ou ni l'un ni l'autre. Adopter
la version que la table détient est refusé, tout comme une création retirée ; une table suit 20 créations au plus. Ce que
`tilttek/table-rules` refuse — trop de règles, une variante que le système de jeu n'offre pas, un livre de règles changé
entre-temps — passe comme sa propre exception, et rien n'est gardé.

`Adoption::drop()` cesse de suivre une création maison et retire les règles qu'elle a apportées de celles de la table ;
les variantes qu'elle a apportées restent, pour que le maître de jeu les retire avec `tilttek/table-rules`. Une table
laissée sans règle ni variante est refusée.

## Abonnements

`Adoption::subscriptions()` donne les créations maison qu'une table suit, par identifiant, sous forme de
`View\SubscriptionView` :

| `View\SubscriptionState` | Quand | `changes` |
|---|---|---|
| `UpToDate` | La table détient la dernière version. | null |
| `UpdateAvailable` | Une version plus récente est sortie. | Ce qui a changé entre la version adoptée et la dernière. |
| `Retired` | La création est retirée, n'est plus trouvée, ou n'a plus la version adoptée. | null |

`toArray()` donne une vue en données simples, avec le titre et les numéros de la version adoptée et de la dernière.

## Paquets de contenu

`Codec\DraftJson` écrit un brouillon dans un document JSON et le relit, pour exporter une version et l'importer
ailleurs :

```json
{
    "format": "tilttek.homebrew-hub.draft",
    "version": 1,
    "title": "Gritty healing",
    "summary": null,
    "tags": ["grim"],
    "licence": "cc-by-sa",
    "system": "srd-5",
    "variants": ["slow-healing"],
    "note": null,
    "rules": [{"id": "rest", "title": "Rest", "text": "A long rest takes a week.", "category": "healing"}]
}
```

La lecture refuse avec `InvalidHomebrew` un document de plus de 512 Kio, imbriqué plus profondément que le format, d'un
autre format ou d'une autre version, avec une clé que le format ne connaît pas ou une valeur du mauvais type, et toute
valeur hors des bornes d'un brouillon. Les clés facultatives peuvent être omises. Le codec ne lit jamais un fichier ni une
adresse : l'application lui donne le texte.
