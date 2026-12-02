<!-- phil-dev source-sha256=bba20640a1fc91a13ebb9c91bab59e9141061cb55b3ba3b0fd13e172828646d2 -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Le journal

| Type | Rôle |
|---|---|
| `Journal` | Le service : rédiger, assembler, obtenir, lister, retitrer, écrire, accepter, publier, retirer et supprimer des entrées ; lire et chronologie pour un lecteur. |
| `Entry` | Une entrée de journal : son genre, son auteur, son titre, ses blocs, son public, son sujet, son état, l'heure de sa publication et sa version. |
| `Genre` | Séance, personnage, solo ou partie ; si un genre exige un sujet. |
| `EntryState` | Brouillon ou publiée. |
| `Audience` | Tous, le meneur de jeu et l'auteur, ou l'auteur seul. |
| `Block` | Un bloc d'une entrée : son texte, son type, son public, son secret, son origine, sa source et ses mentions. |
| `BlockKind` | Texte, jet, oracle, amorce ou événement. |
| `BlockOrigin` | Écrit, assemblé ou proposé. |
| `SessionEvent` | Quelque chose qui s'est passé dans une séance, résumé pour un brouillon. |
| `WriterRotation` | Nomme le prochain rédacteur du résumé d'une séance. |
| `Mention` | Une page nommée dans un texte : le nom, le texte montré et sa source. |
| `Mentions` | Lit les mentions d'un texte, en une seule passe. |

## Une entrée telle qu'un lecteur la voit

| Type | Rôle |
|---|---|
| `Reader` | Qui lit : une personne et un instantané de ce qu'elle sait. |
| `EntryView` | Une entrée telle qu'un lecteur la voit, et ses tableaux pour du JSON. |
| `BlockView` | Un bloc tel qu'un lecteur le voit : ses segments et son texte simple. |
| `Segment` | Un morceau d'un bloc : du texte, ou un lien vers une page. |
| `SegmentKind` | Texte ou lien. |
| `Export\MarkdownExport` | Écrit des entrées en un seul document Markdown. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\JournalStoreInterface` | Conserve les entrées à une version. |
| `Contract\PageDirectoryInterface` | Dit à quelle page mène chaque nom, pour un lecteur. |
| `Contract\SessionEventSourceInterface` | Donne ce qui s'est passé dans une séance. |
| `Contract\JournalObserverInterface` | Informé des événements d'un journal. |
| `Store\InMemoryJournalStore` | Les entrées en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\JournalEventInterface` | Tous les événements. |
| `Event\EntryDrafted` | Une entrée a été rédigée. |
| `Event\EntryChanged` | Une entrée a changé. |
| `Event\EntryPublished` | Une entrée a été publiée, avec son genre et son auteur. |
| `Event\EntryWithdrawn` | Une entrée publiée est redevenue un brouillon. |
| `Event\EntryRemoved` | Une entrée a été effacée. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\JournalExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidJournal` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\JournalRefused` | Un appel bien formé mais non permis. |
| `Exception\EntryNotFound` | Aucune entrée, ou une entrée que le lecteur ne peut pas lire. |
| `Exception\JournalConflict` | L'entrée a changé depuis qu'elle a été lue. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme d'un identifiant. |
| `Internal\Text` | Les formes d'un titre, d'un nom et du texte d'un bloc. |
