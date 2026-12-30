<!-- phil-dev source-sha256=3b00252c061c35b910710eac87e464856023fb2be22694dc3a52e79ed90fad97 -->
# Import de collection

Un membre importe sa collection depuis le fichier qu'il exporte d'un autre catalogue. L'import lit le fichier, y trouve
ses jeux dans le catalogue par identifiant, et les renvoie pour que l'application les garde sur l'étagère du membre.
Rien n'est ajouté au catalogue à partir du fichier, et aucune API n'est appelée : un fichier seulement.

```php
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameCatalog\Import\CollectionImporter;
use Tilttek\GameCatalog\Import\CollectionReader;
use Tilttek\GameCatalog\Import\Columns;

$file = new CollectionReader()->read($upload, Columns::geekExport(IdentifierScheme::RpgGeek));
$import = new CollectionImporter($store)->import($file);   // the role-playing games

$import->items;        // CollectionItem: the entry, its statuses, the priority of a wish, the plays
$import->unmatched;    // the identifiers no visible entry holds, for the member to propose the game
$import->otherKinds;   // the games of other kinds than those imported
$import->file->errors; // the rows left out, with their line and why
```

## Le fichier

Un CSV selon la RFC 4180 : une ligne d'en-tête d'abord, en UTF-8 avec ou sans marque d'ordre des octets, des champs
entre `"` quand ils contiennent le délimiteur, un guillemet ou un saut de ligne ; les lignes finissent par CRLF, LF ou
CR. `Columns` dit quelles colonnes sont lues, d'après leur en-tête, apparié sans égard à la casse et sans les espaces
autour :

| Colonne | Lue comme |
|---|---|
| L'identifiant | Un identifiant de la base, obligatoire |
| La base, ou une seule base pour le fichier | `boardgamegeek`, `rpggeek` ou `wikidata` |
| Chaque colonne de statut | `1`, `yes`, `y`, `oui`, `o`, `true` ou `x` donnent le statut ; `0`, `no`, `n`, `non`, `false` ou le vide ne le donnent pas |
| La priorité | La priorité d'un souhait, de 1 à 5 |
| Les parties | Les parties jouées, de 0 à 100 000 |

Toute autre colonne n'est pas lue : le nom d'un jeu, une note, un commentaire. `Columns::geekExport()` donne les
colonnes de la collection exportée de BoardGameGeek ou de RPGGeek — `objectid`, `own`, `prevowned`, `preordered`,
`fortrade`, `want`, `wanttobuy`, `wanttoplay`, `wishlist`, `wishlistpriority`, `numplays` —, toutes d'une même base. Le
délimiteur est `,`, `;`, une tabulation ou `|`.

## Bornes

Le fichier est téléversé par un membre et personne ne l'a vérifié : `Limits` le borne.

| Limite | Valeur par défaut | Au-delà |
|---|---|---|
| `bytes` | 2 Mio | Le fichier est refusé |
| `rows` | 20 000 | Le fichier est refusé |
| `columns` | 100 | Le fichier est refusé quand son en-tête en a davantage ; une ligne qui en a davantage est écartée, ses cellules comptées avant qu'une seule soit faite |
| `cellBytes` | 4 Kio | La ligne est écartée |
| `errors` | 100 | Les erreurs de ligne suivantes sont comptées dans `moreErrors`, pas gardées |

Un fichier qui n'est pas en UTF-8, n'a pas d'en-tête, n'a pas une colonne obligatoire ou ouvre un guillemet qu'il ne
ferme jamais lève `InvalidCollectionFile` : après un guillemet ouvert, rien ne distingue les lignes du texte de la
cellule. Le message nomme la ligne du fichier où le guillemet s'ouvre.

Une ligne qui ne peut pas être lue — un identifiant hors de sa forme, un statut qui n'est ni oui ni non, une priorité ou
des parties hors des bornes, une cellule manquante parmi les colonnes lues, une cellule remplie au-delà de l'en-tête, du
texte après un guillemet fermant — est écartée avec son numéro, l'en-tête étant la ligne 1, et le lecteur continue. Du
texte après un guillemet fermant veut souvent dire qu'un guillemet laissé ouvert a été fermé par celui d'une ligne
suivante : les lignes entre les deux sont dans la cellule, alors ne retirez rien d'une étagère après un fichier qui a des
erreurs. Un jeu sur deux lignes n'est pas une erreur : un membre peut en posséder deux exemplaires.

## Trouver les jeux

`CollectionImporter::import()` trouve l'entrée de chaque ligne par son identifiant. Il importe les jeux de rôle, sauf
si on lui donne d'autres `GameKind` ; une entrée masquée ou absente du catalogue va dans `unmatched`, une entrée d'un
autre genre dans `otherKinds`, chaque identifiant une fois.

Les lignes d'une même entrée — deux exemplaires d'un jeu, ou le même jeu sous deux identifiants — font un seul élément,
et celles qui suivent la première sont comptées dans `duplicates`. L'élément a tous les statuts que donnent ses lignes,
la plus haute priorité et le plus grand nombre de parties. Quand un exemplaire a été vendu et qu'un autre est encore
possédé, le jeu est possédé.
