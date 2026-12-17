<!-- phil-dev source-sha256=d0d853a89451e397f1c7586fb2fb4e1563916bbc066578db66a65c0135790a33 -->
<!-- phil-dev source-sha256=0 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/campaign-wiki` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.2-alpha.

### Sécurité

- La `WikiRefused` levée pour un nom qu'une autre page porte ne donne plus l'identifiant de cette page : l'appelant
  apprenait l'identifiant d'une page secrète en essayant un de ses noms (audit T-80).
- La `WikiRefused` levée pour un nom qu'une autre page porte, et la `WikiConflict` du stockage pour un nom pris
  entre-temps, disent seulement que le nom est indisponible — `The name "…" is unavailable in the campaign.` —, et
  non plus qu'une autre page de la campagne le porte, qui peut être secrète. Les noms restent uniques dans toute la
  campagne, pages secrètes comprises (suite de l'audit T-80).

## 0.1.1-alpha - 2026-12-16

### Sécurité

- Exige `tilttek/player-knowledge` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `Page` et `PageKind` : une page d'une campagne avec un titre et jusqu'à 16 autres noms de 1 à 150 caractères, uniques
  dans la campagne et comparés par leur clé NFKC sans casse, ce qu'elle décrit — personnage, lieu, faction, objet,
  savoir, événement ou autre —, jusqu'à 200 blocs et le secret qui la cache, conservée à une version.
- `Block` : un texte de 1 à 20 000 caractères en UTF-8, ses mentions et le secret qui le cache.
- `Mentions` et `Mention` : `[[Name]]` et `[[Name|text shown]]` lus en une seule passe sans retour en arrière, jusqu'à
  200 par bloc ; ce qui n'est pas une mention reste du texte.
- `Appearance` : où une page apparaît hors du wiki — une séance, un aide-mémoire, un résumé —, par genre et par
  référence, facultativement derrière un secret.
- `Wiki` : jusqu'à 10 000 pages par campagne créées, renommées, écrites, cachées et retirées avec leurs apparitions ;
  chaque changement fait sur une version, une page modifiée entretemps refusée ; un nom qu'une autre page porte refusé ;
  un secret vérifié comme un de la campagne par `tilttek/player-knowledge` ; jusqu'à 1 000 apparitions par page notées
  et reprises ; un changement qui ne change rien ne conserve ni n'apprend rien ; aucun état gardé entre les appels.
- La lecture pour un lecteur par un `KnowledgeSnapshot` : `read()`, `index()`, `resolve()`, `mentionedIn()`,
  `appearances()` et `export()` ; une page secrète répond comme une page absente ; une mention est un lien vers une page
  que le lecteur voit, un nom qu'aucune page ne porte pour le maître de jeu, du texte simple dans les autres cas.
- `PageView`, `BlockView`, `Segment`, `SegmentKind` et `PageLink` : une page comme un lecteur la voit, et ses tableaux
  pour un export JSON.
- `Export\MarkdownExport` : les pages qu'un lecteur voit en un seul document Markdown, avec des liens internes et des
  noms échappés.
- Les événements `PageCreated`, `PageChanged`, `PageRemoved`, `AppearanceAdded` et `AppearanceRemoved`, par
  identifiants seulement, appris une fois à un `Contract\WikiObserverInterface`.
- `Contract\WikiStoreInterface`, des pages conservées à une version avec des clés de nom uniques, et
  `Store\InMemoryWikiStore` pour les tests, ses noms et ses mentions indexés.
- Les exceptions `InvalidWiki`, `WikiRefused`, `PageNotFound` et `WikiConflict`, sous
  `CampaignWikiExceptionInterface`.
- Une cible de fuzzing des mentions, et un banc d'essai d'une page lue, de « mentionné dans » et d'un long bloc.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
