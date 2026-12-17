<!-- phil-dev source-sha256=73611a6ff26bb81fbc13db86d9d9a05bada21cf258f20102be373a7be5262353 -->
<!-- phil-dev source-sha256=0 -->
# Le wiki

`Wiki` garde les pages du monde d'une campagne et les lit pour un seul lecteur à la fois.

## Pages

Une `Page` appartient à une campagne et contient :

- un identifiant, opaque et stable : de 1 à 128 lettres, chiffres, `_`, `.`, `:` ou `-`, qui commence par une lettre ;
- un titre de 1 à 150 caractères, sans caractères de contrôle ni espaces autour, et jusqu'à 16 autres noms de la même
  forme ;
- ce qu'elle décrit, un `PageKind` : personnage, lieu, faction, objet, savoir, événement ou autre ;
- jusqu'à 200 blocs, dans leur ordre ;
- le secret qui cache la page entière, ou aucun ;
- sa version, augmentée de un à chaque enregistrement.

Une campagne compte jusqu'à 10 000 pages.

`Wiki::create()` fait une page sans blocs ; `rename()` change son titre, ses autres noms ou son genre ; `write()`
remplace ses blocs par ceux qu'on lui donne ; `hide()` met la page derrière un secret, ou la montre à tout lecteur avec
null ; `remove()` l'efface avec ses apparitions. `page()` et `pages()` donnent les pages telles qu'elles sont
conservées, blocs secrets compris : ils sont pour l'éditeur du maître de jeu.

Chaque changement sauf `create()` nomme la version sur laquelle il est fait. Une page enregistrée entretemps lève
`WikiConflict`, rien n'est conservé : l'éditeur relit la page, et l'auteur refait le changement sur elle. Un changement
qui ne change rien — les mêmes noms, les mêmes blocs, le même secret — ne conserve rien et n'apprend rien.

## Noms

Les noms d'une page sont uniques dans sa campagne, pour que chaque mention mène à une seule page. Les noms sont
comparés par une clé : le nom en forme de compatibilité Unicode (NFKC), sans casse, ses suites d'espaces réduites à une
seule. « Duke  Orlo », « duke orlo » et « DUKE ORLO » sont le même nom ; « Café » tapé avec un accent composé ou
combiné aussi. Un nom qu'une autre page porte lève `WikiRefused`, dont le message dit seulement que le nom est
indisponible — ni la page, qui peut être secrète, ni qu'une page le porte —, et la `WikiConflict` du stockage dit de
même ; un nom que la page portait déjà, passé d'un alias au titre, est permis. Un nom reste unique dans toute la
campagne, pages secrètes comprises : un lecteur qui ne voit pas la page apprend que le nom est pris, pas par quoi.

`Wiki::resolve()` donne la page à laquelle un nom mène, comme `PageLink`, quand le lecteur la voit, et null dans le cas
contraire — que aucune page ne porte le nom ou que le lecteur ne puisse pas connaître la page.

## Blocs et mentions

Un `Block` contient un identifiant, unique dans sa page, un texte de 1 à 20 000 caractères en UTF-8 — sans caractères de
contrôle sauf la tabulation et les sauts de ligne — et le secret qui le cache, ou aucun. La bibliothèque ne produit pas
le rendu du texte : elle garde ce que l'auteur a écrit, en Markdown ou en texte brut, et ne le lit que pour ses
mentions.

Une mention s'écrit `[[Name]]`, ou `[[Name|text shown]]`. Le nom compte de 1 à 150 caractères sans crochets, sans `|`
ni sauts de ligne, et le texte montré de 1 à 150 caractères sans crochets ni sauts de ligne ; les espaces autour de
l'un et de l'autre sont retirées, et un texte montré vide retombe sur le nom. Ce qui n'est pas une mention reste du
texte : `[[ ]]`, `[[a name too long
…]]`, un crochet seul. Un bloc compte jusqu'à 200 mentions.

`Mentions::split()` coupe un texte en ses morceaux simples et ses `Mention` ; recollés avec la source de chaque mention,
ils redonnent le texte. La lecture se fait en une seule passe, sans retour en arrière : son coût croît avec la longueur
du texte, quoi qu'il contienne.

## Lecteurs

Tout appel qui lit le wiki pour un lecteur prend un `KnowledgeSnapshot` de `tilttek/player-knowledge` : celui du maître
de jeu, qui connaît tous les secrets ; celui d'un personnage ; celui d'un joueur à la table. Ce qu'un lecteur voit :

- une page sans secret, ou dont le lecteur connaît le secret ; toute autre répond `PageNotFound`, comme une page qui
  n'existe pas, pour qu'un joueur ne puisse pas apprendre qu'une page secrète existe en la demandant ;
- les blocs sans secret, ou dont le lecteur connaît le secret, dans leur ordre ;
- pour chaque mention, un `Segment` : un lien vers la page qu'elle nomme quand le lecteur voit cette page ; pour le
  maître de jeu, un nom qu'aucune page ne porte encore ; du texte simple dans les autres cas. Un joueur lit de la même
  façon une mention d'une page secrète et une mention d'un nom qu'aucune page ne porte : comme du texte simple.

Un instantané lit une seule campagne : une page d'une autre campagne répond `PageNotFound`, et les listes sont vides.

| Appel | Donne |
|---|---|
| `read()` | La `PageView` d'une page : ses noms, son genre et ses `BlockView`, chacun une liste de segments. |
| `index()` | Les `PageLink` de chaque page que le lecteur voit, dans l'ordre où elles ont été créées. |
| `mentionedIn()` | Les `PageLink` des pages qui mentionnent la page dans un bloc que le lecteur voit, la page elle-même omise. |
| `appearances()` | Où la page apparaît, dans la mesure où le lecteur le voit. |
| `export()` | La `PageView` de chaque page que le lecteur voit. |

Une `PageView` ne contient rien que son lecteur ne puisse pas voir : un gabarit qui la reçoit montre tout. Pour vérifier
ce qu'une page montre à un joueur, le maître de jeu la lit avec l'instantané de ce joueur.

Un secret retiré du savoir de la campagne n'est connu de personne sauf du maître de jeu : les blocs et les pages derrière
lui ne se montrent qu'au maître de jeu, jusqu'à ce que l'éditeur les écrive de nouveau sans lui.

## Apparitions

Une `Appearance` dit où une page apparaît hors du wiki : ce qui la tient — `session`, `handout`, `summary` —, sa
référence là-bas, et le secret qu'un lecteur doit connaître pour la voir, ou aucun. `Wiki::appear()` la note une fois
par genre et par référence, et `disappear()` la reprend ; une page compte jusqu'à 1 000 apparitions. Le journal de la
campagne note les pages qu'un résumé mentionne, et chaque page liste alors les séances où elle est apparue.

## Exports

`Wiki::export()` donne chaque page que le lecteur voit, comme il la voit : le wiki entier pour le maître de jeu, ce
qu'un joueur peut emporter chez lui pour un joueur. `PageView::toArray()` transforme une page en tableaux, pour un
export JSON.

`Export\MarkdownExport::document()` écrit des pages en un seul document Markdown : chaque page une ancre HTML
`page-<id>` et un titre de deuxième niveau, ses autres noms en italique, puis ses blocs, chaque lien vers une autre page
un lien interne vers son ancre, chaque nom qu'aucune page ne porte en italique. Le texte d'un bloc est écrit comme son
auteur l'a écrit ; les titres, les autres noms et le texte de chaque lien sont échappés. Un moteur de rendu Markdown
montre le document avec son HTML brut désactivé, sauf pour les ancres.

## Secrets

Un bloc, une page ou une apparition est caché derrière un secret de `tilttek/player-knowledge`. Le wiki demande à
`Knowledge::secret()` si le secret existe et appartient à la campagne de la page avant de le conserver, et lève
`WikiRefused` dans le cas contraire. L'application enregistre le secret — avec une origine de genre `wiki-block` et le
bloc pour référence, par exemple —, écrit ensuite le bloc derrière lui, et le révèle par `Knowledge::reveal()` :
l'instantané suivant du lecteur montre le bloc.
