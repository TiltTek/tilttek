<!-- phil-dev source-sha256=789408a6cd4cc1e96ea9a3961e7be95eeaa78f1fe9dfa3ab268b8f3f486f711e -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/journal` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha : `Journal::assemble()` laisse de côté les événements hors du public du
rédacteur, et un magasin peut refuser une lecture par `JournalConflict`.

### Sécurité

- `Journal::assemble()` ne copie un événement que si le rédacteur est dans son public, lu pour l'auteur de l'événement,
  et en connaît le secret : un événement pour le meneur de jeu ou pour son auteur ne parvient plus au joueur qui rédige
  le résumé, dont les blocs assemblés se lisent comme les siens (audit T-24). `SessionEvent` prend cet auteur,
  `$author`, nul quand l'événement n'est à personne ; `Reader::isIn()` accepte un auteur nul, pour lequel seul le meneur
  de jeu est dans le public du meneur de jeu, et personne dans celui de l'auteur.
- `JournalStoreInterface::entry()` et `entries()` donnent chaque entrée avec ses blocs tels qu'ils étaient à sa version,
  et peuvent lever `JournalConflict::unsettled()` quand le magasin n'a pas pu les lire à une même version ;
  `Journal::entry()`, `entries()`, `read()` et `timeline()` la laissent passer (audit T-65).
- Exige `tilttek/player-knowledge` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-02

### Ajouté

- `Entry`, `Genre` et `EntryState` : une entrée de journal — un résumé de séance, le journal d'un personnage, le
  journal d'un jeu en solo, ou ce qu'un joueur se rappelle d'une partie consignée —, son auteur, un titre de 1 à 150
  caractères, son sujet (obligatoire pour un personnage ou une partie), jusqu'à 200 blocs, son public, sa publication
  et la date de celle-ci, conservée à une version.
- `Block`, `BlockKind` et `BlockOrigin` : un texte de 1 à 20 000 caractères UTF-8 qui contient du texte, un jet, une
  réponse d'oracle, une amorce ou un événement de la séance ; son public, son secret, et s'il a été écrit, assemblé à
  partir d'un événement ou proposé au rédacteur.
- `Audience` : tous les lecteurs, le meneur de jeu et l'auteur, ou l'auteur seul, pour une entrée et pour chacun de ses
  blocs.
- `Mentions` et `Mention` : `[[Name]]` et `[[Name|text shown]]` lus en une seule passe sans retour arrière, jusqu'à 200
  par bloc ; ce qui n'est pas une mention reste du texte.
- `Journal` : jusqu'à 10 000 entrées par journal, rédigées, retitrées, écrites, publiées, retirées et supprimées ;
  chaque changement fait sur une version, une entrée modifiée entre-temps étant refusée ; un secret vérifié comme étant
  de la campagne par `tilttek/player-knowledge` ; un changement qui ne change rien ne conserve ni ne signale rien ;
  aucun état conservé entre les appels.
- `Journal::assemble()` : le brouillon du résumé d'une séance à partir d'au plus 200 événements de la séance, dans
  l'ordre où ils se sont produits, sans ceux dont le rédacteur ne connaît pas le secret ; rien n'est publié de
  lui-même.
- Les blocs proposés : une entrée n'est pas publiée tant qu'un bloc reste proposé, jusqu'à ce que son rédacteur
  l'accepte avec `Journal::accept()` ou le réécrive.
- La lecture pour un `Reader` — une personne et un `KnowledgeSnapshot` — : `read()` et `timeline()`, par genre ou par
  sujet ; un brouillon lu par son auteur et le meneur de jeu seulement ; une entrée gardée à l'abri d'un lecteur lui
  répond comme une entrée absente ; une mention devient un lien vers une page que le lecteur voit, par un
  `Contract\PageDirectoryInterface` interrogé une fois par appel.
- `EntryView`, `BlockView`, `Segment` et `SegmentKind` : une entrée telle qu'un lecteur la voit, et ses tableaux pour
  un export JSON.
- `Export\MarkdownExport` : les entrées qu'un lecteur voit en un seul document Markdown, les jets, les réponses
  d'oracle et les amorces en citations, les liens vers les pages selon un patron.
- `WriterRotation` : le prochain rédacteur du résumé d'une séance, à partir d'une liste d'au plus 1 000 personnes et de
  ceux qui ont écrit jusqu'ici.
- Les événements `EntryDrafted`, `EntryChanged`, `EntryPublished` (avec le genre et l'auteur), `EntryWithdrawn` et
  `EntryRemoved`, par identifiants seulement, signalés une seule fois à un `Contract\JournalObserverInterface`.
- `Contract\JournalStoreInterface`, les entrées conservées à une version, et `Store\InMemoryJournalStore` pour les
  tests ; `Contract\SessionEventSourceInterface` et `SessionEvent`, ce qui s'est passé dans une séance.
- Les exceptions `InvalidJournal`, `JournalRefused`, `EntryNotFound` et `JournalConflict`, sous
  `JournalExceptionInterface`.
- Une cible de fuzzing des mentions, et un banc d'essai d'une entrée lue, de la chronologie d'un personnage et d'un
  brouillon assemblé.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
