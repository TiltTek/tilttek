<!-- phil-dev source-sha256=fff9ba59654e38a847b90614c26f50e687efdf6e93e44c526835351953f4ce2c -->
# Le journal

Un journal contient des entrées ; chaque entrée appartient à un seul journal, par son identifiant. Pour une campagne,
l'identifiant du journal est la campagne de ses connaissances dans `tilttek/player-knowledge`, de sorte que les secrets
de ses blocs sont ceux de la campagne.

## Les genres

| Genre | Raconte | Sujet |
|---|---|---|
| `Genre::Session` | Le résumé d'une séance, écrit par le meneur de jeu ou un joueur, ou assemblé à partir de ce qui s'est passé. | La séance, facultative. |
| `Genre::Character` | Le journal d'un personnage, écrit par son joueur. | Le personnage, obligatoire. |
| `Genre::Solo` | Le journal d'un jeu joué seul, ses jets et ses réponses d'oracle placés dans le texte. | Facultatif. |
| `Genre::Play` | Ce qu'un joueur se rappelle d'une partie consignée dans un registre des parties jouées, jeux de société compris. | La partie consignée, obligatoire. |

Une entrée de partie nomme la partie dont elle se souvient et ne contient que ce que le joueur en écrit : les joueurs,
les pointages et le gagnant restent dans le registre des parties jouées, que l'application lit à côté de l'entrée.

## Les entrées

`Journal::draft()` rédige une entrée sans blocs : son identifiant, son journal, son genre, son auteur, un titre de 1 à
150 caractères, son sujet et son public. Un journal contient 10 000 entrées au plus.

- `retitle()` change le titre, le public ou le sujet ;
- `write()` écrit les blocs, jusqu'à 200, à la place de ceux que l'entrée contenait ; une entrée publiée reste
  publiée ;
- `accept()` prend un bloc proposé comme le bloc propre du rédacteur ;
- `publish()` publie l'entrée à l'heure donnée ; une entrée déjà publiée garde sa première heure ;
- `withdraw()` ramène une entrée publiée à l'état de brouillon ;
- `remove()` l'efface.

Chaque changement nomme la version sur laquelle il a été fait : une entrée modifiée entre-temps est refusée avec
`JournalConflict`, rien n'est conservé, et le changement est refait sur l'entrée relue. Un changement qui ne change
rien ne conserve ni ne signale rien.

`entry()` et `entries()` donnent les entrées telles qu'elles sont conservées, brouillons et blocs compris : ce sur quoi
travaille un éditeur. Elles sont réservées à qui peut modifier, jamais à un lecteur.

## Les blocs

Un `Block` contient un texte de 1 à 20 000 caractères UTF-8 — le Markdown ou le texte simple que son auteur a écrit,
que la bibliothèque ne lit que pour ses mentions — et :

- son type, pour le rendu : `BlockKind::Text`, `Roll` (un jet et son résultat, tels que l'application les a notés),
  `Oracle` (une question et sa réponse), `Prompt` (une amorce d'écriture) ou `Event` (quelque chose qui s'est passé
  dans une séance) ;
- son public et son secret, ci-dessous ;
- son origine : `BlockOrigin::Written` par le rédacteur, `Assembled` à partir d'un événement de la séance, ou
  `Proposed` au rédacteur ;
- sa source : ce dont il a été assemblé, ou rien.

Les jets et les réponses d'oracle sont notés comme du texte : la bibliothèque ne lance aucun dé et n'interroge aucun
oracle. Une application qui lance des dés avec `tilttek/dice` écrit l'expression et le résultat dans un bloc de jet.

## Qui lit quoi

Une entrée et chacun de ses blocs ont un public :

| Public | Lu par |
|---|---|
| `Audience::Everyone` | Tous les lecteurs du journal. |
| `Audience::GameMaster` | Le meneur de jeu — un lecteur dont l'instantané sait tout — et l'auteur. |
| `Audience::Author` | L'auteur seul : le meneur de jeu ne le lit pas non plus. |

Un bloc peut aussi se cacher derrière un secret de la campagne : un lecteur le voit une fois le secret qui lui est
révélé, comme `tilttek/player-knowledge` l'enregistre, et le meneur de jeu le voit toujours. Un bloc est vu quand son
lecteur est dans son public et connaît son secret.

Un brouillon est lu par son auteur et le meneur de jeu seulement ; une entrée publiée, par son public. Une entrée qu'un
lecteur ne peut pas lire répond comme une entrée absente.

## Les brouillons tirés de la séance

`Journal::assemble()` rédige le résumé d'une séance à partir des événements que donne le
`Contract\SessionEventSourceInterface` de l'application : un jet, une carte piochée, une quête acceptée, un butin
trouvé, une note, chacun étant un `SessionEvent` avec sa référence, sa ligne de texte, son heure, son type, son
public, son secret et son auteur.

- Les événements sont triés selon l'heure où ils se sont produits ; ceux de la même heure gardent l'ordre donné.
- Un événement dont le rédacteur ne connaît pas le secret est laissé de côté : un joueur qui écrit le résumé ne lit
  jamais dans son brouillon ce qu'il n'a jamais appris.
- Un événement hors du public du rédacteur est laissé de côté, son public étant lu pour l'auteur de l'événement : un
  événement pour le meneur de jeu va au meneur de jeu et à son auteur, un événement pour son auteur va à son auteur
  seul, et un événement sans auteur pour l'un ou l'autre n'est assemblé que par le meneur de jeu, ou par personne. Un
  bloc assemblé se lit comme celui du rédacteur : un événement qui lui est caché lui parviendrait sinon.
- Chaque événement devient un bloc assemblé à partir de lui, `event-1`, `event-2`…, sa source étant la référence de
  l'événement.
- Une séance donne 200 événements au plus, un bloc chacun.
- Le brouillon est une entrée de séance du rédacteur, son sujet étant la séance. Rien n'est publié : le rédacteur
  réécrit le brouillon, y ajoute, en retire ce qui n'a pas sa place, puis le publie.

## Les propositions et les révisions

Un bloc proposé au rédacteur — un résumé rédigé par un assistant à partir de la séance, un texte offert par un autre
joueur — s'écrit avec `BlockOrigin::Proposed`. Une entrée qui contient un bloc proposé n'est pas publiée, et une entrée
publiée n'en reçoit aucun : le rédacteur accepte le bloc avec `accept()`, qui garde son texte comme le sien, ou le
réécrit. Un bloc assemblé n'a pas besoin d'être accepté : le rédacteur qui publie l'entrée le publie.

## Le tour d'écrire

`WriterRotation::next()` nomme qui écrit le résumé de la prochaine séance : le premier membre de la liste qui n'en a
jamais écrit, sinon le membre dont le dernier résumé est le plus ancien. Sa liste contient de 1 à 1 000 personnes ; les
personnes qui ont écrit mais ont quitté la liste sont passées. Une application récompense le rédacteur quand elle
reçoit `EntryPublished` pour une entrée de séance, qui porte l'auteur.

## La lecture

Un `Reader` est une personne et un `KnowledgeSnapshot` ; le journal qu'il lit est la campagne de l'instantané, et un
instantané qui sait tout est celui du meneur de jeu.

- `read()` donne une entrée telle que le lecteur la voit : un `EntryView` qui contient les blocs que le lecteur voit,
  dans leur ordre ;
- `timeline()` donne chaque entrée du journal du lecteur que celui-ci voit, dans l'ordre où elles ont été rédigées,
  d'un seul genre ou d'un seul sujet si on le demande : les séances racontées, le journal d'un personnage.

Chaque `BlockView` contient son texte découpé en `Segment` : du texte simple, ou un lien vers une page. Une mention
`[[Name]]` ou `[[Name|text shown]]` est un lien quand le `Contract\PageDirectoryInterface` de l'application dit que le
nom mène à une page que le lecteur voit, et du texte simple qui montre son texte autrement. Le répertoire est interrogé
une fois par appel, pour les noms des blocs que le lecteur voit : un nom dans un bloc gardé à l'abri du lecteur n'est
jamais demandé.

Une mention est lue en une seule passe sans retour arrière : un nom de 1 à 150 caractères sans crochets, sans « | » et
sans saut de ligne ; tout autre contenu entre crochets reste du texte. Un bloc contient 200 mentions au plus.
`Block::mentionNames()` donne les noms qu'un bloc mentionne, chacun une seule fois : ce qu'une application note comme
les pages dont une entrée parle, comme les apparitions d'une page de `tilttek/campaign-wiki`, derrière le secret du
bloc.

## Les exports

`EntryView::toArray()` donne des tableaux simples pour un export JSON, l'heure de publication en RFC 3339.
`Export\MarkdownExport` écrit des entrées en un seul document Markdown : chaque entrée une ancre et un titre, le jour
de sa publication, ses blocs dans leur ordre — un jet, une réponse d'oracle ou une amorce en citation — et chaque lien
vers une page là où l'application la conserve, donné sous forme de patron comme `%s.md` ou
`https://example.org/wiki/%s`. Le texte d'un bloc est écrit tel que son auteur l'a écrit ; le titre et le texte de
chaque lien sont échappés.

Ce qu'un lecteur exporte est ce que `timeline()` lui donne : rien de ce qu'il ne peut pas lire.
