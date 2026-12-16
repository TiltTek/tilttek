<!-- phil-dev source-sha256=bd3a2c92c04c04d66847f1e24aa8ba6af7d78355e918d24de9954cac1b4b365f -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Conserver les entrées | Implémentez `Contract\JournalStoreInterface`, et passez-la à `Journal`. |
| Relier des noms au monde de la campagne | Implémentez `Contract\PageDirectoryInterface`, et passez-la à `Journal`. |
| Rédiger des résumés à partir de la séance | Implémentez `Contract\SessionEventSourceInterface`, et passez-la à `Journal`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\JournalObserverInterface`, et passez-la à `Journal`. |
| Montrer une entrée | Produisez le rendu des `Segment` de chaque `BlockView` d'un `EntryView`, chaque bloc selon son type. |
| Dire qui peut écrire ou lire | Vérifiez-le dans l'application avant d'appeler `Journal`. |

## Le magasin

`Contract\JournalStoreInterface` conserve les entrées, chacune à une version :

- `entry()` en donne une par son identifiant, ou null ; `entries()` donne celles d'un journal, dans l'ordre où elles
  ont été conservées la première fois ; `countEntries()` dit combien un journal en contient ;
- `save()` conserve une entrée à la version suivante et la retourne. Une entrée à la version 0 est nouvelle, et le
  magasin n'en a aucune de son identifiant ; toute autre n'est conservée que si le magasin la détient à cette version,
  dans le même journal. `JournalConflict` est levée autrement, rien n'est conservé ;
- `delete()` efface une entrée quand le magasin la détient à sa version, et lève `JournalConflict` autrement, rien
  n'est effacé.

Un magasin de base de données conserve les entrées dans une table indexée sur le journal et l'ordre de première
conservation, la version comparée dans l'`UPDATE` lui-même, et les blocs avec l'entrée, en JSON ou dans leur propre
table, chacun avec son identifiant, son texte, son type, son public, son secret, son origine et sa source.

`Store\InMemoryJournalStore` les conserve en mémoire, aussi longtemps que l'objet existe : il sert aux tests.

## Le répertoire

`Contract\PageDirectoryInterface::resolve()` reçoit un journal, les noms que mentionnent les blocs qu'un lecteur voit,
chacun une seule fois tel qu'il a été saisi, et l'instantané du lecteur. Elle retourne l'identifiant de la page de
chaque nom que le lecteur voit, par nom, et omet les autres : un nom qu'aucune page ne porte et un nom dont le lecteur
ne peut connaître la page se lisent de la même façon. Un adaptateur sur `tilttek/campaign-wiki` appelle
`Wiki::resolve()` pour chaque nom avec le même instantané.

## La source d'événements

`Contract\SessionEventSourceInterface::events()` donne les `SessionEvent` d'une séance d'un journal, dans n'importe
quel ordre : les jets de `tilttek/dice`, les cartes piochées, les quêtes de `tilttek/quests`, le butin, les notes
prises pendant la séance, chacun résumé en une ligne de texte. Elle en donne 200 au plus ; davantage est refusé.
Chaque événement porte le public et le secret que son bloc reprend, et son auteur — la personne dont c'est le jet ou
la note — quand son public en dépend : un événement pour le meneur de jeu ou pour son auteur, sans auteur, n'est
assemblé que par le meneur de jeu, ou par personne.

## L'observateur et ses événements

`Contract\JournalObserverInterface::notify()` est informé de chaque fait une fois conservé, par identifiants
seulement :

| Événement | Quand | Porte |
|---|---|---|
| `Event\EntryDrafted` | Une entrée a été rédigée, à la main ou assemblée à partir d'une séance. | l'entrée, le journal |
| `Event\EntryChanged` | Son titre, son public, son sujet ou ses blocs ont changé, ou un bloc a été accepté. | l'entrée, le journal |
| `Event\EntryPublished` | Une entrée a été publiée. | l'entrée, le journal, le genre, l'auteur |
| `Event\EntryWithdrawn` | Une entrée publiée est redevenue un brouillon. | l'entrée, le journal |
| `Event\EntryRemoved` | Une entrée a été effacée. | l'entrée, le journal |

Chaque événement implémente `Event\JournalEventInterface`. Un changement qui ne change rien ne conserve rien et ne
signale rien. Aucun événement ne porte de titre ni de texte : une application envoie un message avec les seuls
identifiants — pour récompenser le rédacteur du résumé d'une séance, pour noter les pages qu'une entrée mentionne, pour
dire à la table qu'un résumé est paru —, et le *handler* lit le reste dans le magasin.

## Qui peut faire quoi

`Journal` ne sait pas qui l'appelle. L'application vérifie avant chaque appel que le membre en a le droit : l'auteur
d'une entrée et le meneur de jeu de la campagne l'écrivent, acceptent ses blocs, la publient, la retirent et la
suppriment, et lisent `entry()` et `entries()` ; tout autre lecteur lit par `read()` et `timeline()` avec son propre
instantané. Une application ne laisse jamais un joueur cacher un bloc derrière un secret qu'il ne connaît pas, ni lire
les entrées d'un autre journal.
