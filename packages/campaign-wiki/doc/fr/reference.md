<!-- phil-dev source-sha256=a95070d2c4c0c1f4eaf257256ffeaa479f16dd691ce7dd35db724691b15152c8 -->
<!-- phil-dev source-sha256=0 -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Le wiki

| Type | Rôle |
|---|---|
| `Wiki` | Le service : créer, obtenir, lister, renommer, écrire, cacher et retirer des pages ; noter et reprendre des apparitions ; lire, indexer, résoudre, mentionné dans, apparitions et exporter pour un lecteur. |
| `Page` | Une page d'une campagne : son titre, ses autres noms, son genre, ses blocs, son secret et sa version. |
| `PageKind` | Personnage, lieu, faction, objet, savoir, événement ou autre. |
| `Block` | Un bloc d'une page : son texte, ses mentions et son secret. |
| `Mention` | Une page nommée dans un texte : le nom, le texte montré, sa clé et sa source. |
| `Mentions` | Lit les mentions d'un texte, en une seule passe. |
| `Appearance` | Où une page apparaît : un genre, une référence et un secret. |

## Une page comme un lecteur la voit

| Type | Rôle |
|---|---|
| `PageView` | Une page comme un lecteur la voit, et ses tableaux pour JSON. |
| `BlockView` | Un bloc comme un lecteur le voit : ses segments et son texte brut. |
| `Segment` | Un morceau d'un bloc : du texte, un lien vers une page, ou un nom qu'aucune page ne porte. |
| `SegmentKind` | Texte, lien ou recherché. |
| `PageLink` | Une page dans une liste : son identifiant, son titre et son genre. |
| `Export\MarkdownExport` | Écrit des pages en un seul document Markdown. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\WikiStoreInterface` | Garde les pages à une version, leurs noms uniques, et leurs apparitions. |
| `Contract\WikiObserverInterface` | Informé des événements du wiki d'une campagne. |
| `Store\InMemoryWikiStore` | Les pages et les apparitions en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\WikiEventInterface` | Chaque événement. |
| `Event\PageCreated` | Une page a été créée. |
| `Event\PageChanged` | Les noms, le genre, les blocs ou le secret d'une page ont changé. |
| `Event\PageRemoved` | Une page a été effacée, avec ses apparitions. |
| `Event\AppearanceAdded` | Une page a été notée comme apparaissant quelque part. |
| `Event\AppearanceRemoved` | Une apparition d'une page a été reprise. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\CampaignWikiExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidWiki` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\WikiRefused` | Un appel bien formé mais non permis. |
| `Exception\PageNotFound` | Aucune page n'a l'identifiant, ou son lecteur ne peut pas la connaître. |
| `Exception\WikiConflict` | Ce qui est conservé a changé depuis sa lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme d'un identifiant. Interne. |
| `Internal\Text` | Les formes d'un nom et du texte d'un bloc. Interne. |
| `Internal\Name` | La clé par laquelle un nom est comparé. Interne. |
