<!-- phil-dev source-sha256=aed173f8481c97cd11ade34dcc6256dc27cc7f43fc36493a599f4c2173888c14 -->
<!-- phil-dev source-sha256=0 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les pages et leurs apparitions | Implémentez `Contract\WikiStoreInterface`, et passez-le à `Wiki`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\WikiObserverInterface`, et passez-le à `Wiki`. |
| Montrer une page | Produisez le rendu des `Segment` de chaque `BlockView` d'une `PageView` : texte, lien ou nom qu'aucune page ne porte. |
| Dire qui peut écrire ou lire | Vérifiez-le dans l'application avant d'appeler `Wiki`. |

## Le magasin

`Contract\WikiStoreInterface` garde les pages, chacune à une version, et leurs apparitions :

- `page()` en donne une par son identifiant, ou null ; `pages()` donne celles d'une campagne, dans l'ordre où elles ont
  été conservées la première fois ; `countPages()` dit combien une campagne en compte ;
- `pagesNamed()` donne, par clé, les pages d'une campagne qui portent les clés de nom demandées, en omettant les clés
  qu'aucune page ne porte ; `pagesMentioning()` donne les pages d'une campagne dont les blocs mentionnent une des clés,
  dans l'ordre où elles ont été conservées la première fois ;
- `save()` conserve une page à la version suivante et la retourne. Une page à la version 0 est neuve, et le magasin n'a
  rien sous son identifiant ; toute autre n'est conservée que si le magasin la tient à cette version, dans la même
  campagne. Une clé de nom qu'une autre page de la campagne porte est refusée aussi. `WikiConflict` est levée dans
  chaque cas, rien n'est conservé ;
- `delete()` efface une page avec ses apparitions, quand le magasin la tient à sa version, et lève `WikiConflict` dans le
  cas contraire, rien n'est effacé ;
- `appearances()` donne où une page apparaît, dans l'ordre conservé ; `addAppearance()` en conserve une, et retourne
  false quand une du même genre et de la même référence est déjà conservée ; `removeAppearance()` en efface une, et dit
  s'il y en avait une.

`Page::nameKeys()` et `Page::mentionKeys()` donnent les clés à indexer. Un magasin de base de données tient :

- une table des noms, unique sur la campagne et la clé, écrite avec la page dans une seule transaction : deux éditeurs
  qui donnent le même nom en même temps se départagent par la clé unique, le second refusé avec `WikiConflict` ;
- une table des mentions, la campagne, la clé et la page, indexée sur la campagne et la clé, réécrite avec la page :
  `pagesMentioning()` la lit à chaque « mentionné dans » ;
- les blocs avec la page, en JSON ou dans leur propre table, chacun avec son identifiant, son texte et son secret.

`Store\InMemoryWikiStore` les garde en mémoire, aussi longtemps que l'objet dure : il est pour les tests.

## L'observateur et ses événements

`Contract\WikiObserverInterface::notify()` apprend chaque fait une fois conservé, par identifiants seulement :

| Événement | Quand | Porte |
|---|---|---|
| `Event\PageCreated` | Une page a été créée. | la page, la campagne |
| `Event\PageChanged` | Ses noms, son genre, ses blocs ou son secret ont changé. | la page, la campagne |
| `Event\PageRemoved` | Une page a été effacée, avec ses apparitions. | la page, la campagne |
| `Event\AppearanceAdded` | Une page a été notée comme apparaissant quelque part. | la page, la campagne, le genre, la référence |
| `Event\AppearanceRemoved` | Une apparition a été reprise. | la page, la campagne, le genre, la référence |

Chaque événement implémente `Event\WikiEventInterface`. Un changement qui ne change rien ne conserve rien et n'apprend
rien. Aucun événement ne porte un titre ni un texte : une application envoie un message avec les seuls identifiants —
pour rafraîchir l'index de recherche, pour pousser la page aux lecteurs qui l'ont ouverte —, et le *handler* lit le reste
dans le magasin, à travers un instantané de chaque lecteur.

## Qui peut faire quoi

`Wiki` ne sait pas qui l'appelle. L'application vérifie avant chaque appel que le membre le peut : le maître de jeu de
la campagne crée, renomme, écrit, cache et retire des pages, note leurs apparitions, et lit `page()`, `pages()` et
l'instantané du maître de jeu ; un joueur lit à travers l'instantané de sa propre perspective, jamais celui d'un autre.
Une application qui laisse les joueurs écrire des pages le vérifie de la même façon, et ne les laisse jamais cacher un
bloc derrière un secret qu'ils ne connaissent pas.
