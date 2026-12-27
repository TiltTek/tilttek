<!-- phil-dev source-sha256=f37ecb5242619aaa8e8e48385caea7335ee6d0e8f588d5251b642e4d2b5e7874 -->
# Importation et exportation

## Le fichier de collection

Un membre exporte sa collection de BoardGameGeek ou de RPGGeek et envoie le fichier CSV, de 2 Mio et 20 000 lignes au
plus. `tilttek/game-catalog` lit l'identifiant de chaque jeu, ses statuts, la priorité du souhait et les parties, et
rien d'autre ; aucun autre site n'est appelé. Les jeux sont ceux que contient le catalogue de l'application : rien n'y
est ajouté.

Un jeu possédé, déjà possédé, précommandé ou à échanger devient un exemplaire, et un jeu souhaité devient un souhait.
Une importation suivante les met à jour. Les exemplaires ajoutés à la main ne changent jamais. Les parties du fichier
remplacent celles de la note, même tapées à la main, sauf si le fichier dit 0.

## Synchroniser

Par défaut, un exemplaire déjà importé que le fichier ne nomme plus reste tel quel. Le membre peut demander de marquer
ceux-là comme déjà possédés. Le bundle le fait seulement quand le fichier peut le dire, et ajoute le fichier sinon :

| Ce qui ne va pas dans le fichier | Pourquoi rien n'est marqué |
|---|---|
| Une ligne n'a pas pu être lue | Son jeu ressemblerait à un jeu que le membre a donné. |
| Il n'a pas de colonne `own` | Tous les jeux y ressembleraient. |
| Il ne possède aucun jeu | Une liste de souhaits exportée seule, ou un fichier vide. |

Le rapport dit alors d'abord que rien n'a été retiré de la ludothèque, et pourquoi : la ligne qui n'a pas pu être lue,
par son numéro dans le fichier, et combien d'autres. Il donne aussi les nombres, les lignes laissées de côté, les jeux
dont les statuts ne vont pas ensemble et ceux que le catalogue n'a pas, 100 de chaque au plus. Il attend dans la session
du membre jusqu'à sa prochaine importation.

Deux lignes du même jeu ne sont pas une erreur : un membre peut en posséder deux exemplaires. La synchronisation
continue, et l'importation place un seul exemplaire ; le rapport demande au membre d'ajouter les autres à la main.

Un fichier vide ne vide jamais une ludothèque. Un membre qui n'a plus aucun jeu ouvre « Retirer tous mes exemplaires »,
au bas de sa ludothèque : une page dit combien d'exemplaires partent, puis demande de confirmer. Les souhaits et les
notes restent.

## Depuis le code

```php
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameShelf\ImportMode;

$report = $imports->import($member, $contents, IdentifierScheme::BoardGameGeek, ImportMode::Synchronize);

$report->copiesAdded;
$report->refusal; // a SyncRefusal when the file was added instead of synchronized
```

`$imports` est le service `Tilttek\GameShelfBundle\Application\CollectionImports`, présent quand `catalog_store` est
réglé.

## Les fichiers CSV

Trois fichiers, pour le membre seul : ses exemplaires, sa liste de souhaits et ses notes, avec tout ce qu'il a écrit.
Les jeux y sont écrits par leurs identifiants dans le catalogue. Une cellule qu'un tableur lirait comme une formule est
écrite comme du texte, précédée d'une apostrophe.
