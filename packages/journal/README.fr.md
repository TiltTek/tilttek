<!-- phil-dev source-sha256=803aa2b8df36e6e70d70dbf876171c555df4e379ffb9737510833de1c908baa9 -->
# tilttek/journal

**L'histoire d'une campagne dans un journal : des résumés de séance rédigés à partir de ce qui s'est passé et révisés
avant d'être publiés, le journal d'un personnage tenu par son joueur, des journaux de jeu en solo, et ce que les
joueurs se rappellent des parties qu'ils ont consignées — chaque bloc gardé à l'abri des lecteurs à qui il n'est pas
destiné.**

tilttek/journal conserve les entrées d'un journal — celui d'une campagne, d'un jeu en solo, d'une table — et lit
chacune d'elles pour un seul lecteur à la fois. Ce qu'un lecteur sait vient de `tilttek/player-knowledge` : un bloc
secret d'une entrée est l'un de ses secrets, vu par les joueurs à qui il a été révélé et par le meneur de jeu.

- **Quatre genres.** Un résumé de séance, le journal d'un personnage (son sujet est le personnage), le journal d'un jeu
  en solo, et ce qu'un joueur se rappelle d'une partie consignée dans un registre des parties jouées (son sujet est la
  partie : l'entrée lit ce registre, elle ne le copie pas).
- **Rédigé à partir de la séance.** Les jets, les cartes piochées, les quêtes et le butin d'une séance, tels que
  l'application les résume, deviennent un brouillon dans l'ordre où ils se sont produits, sans les événements dont le
  rédacteur ne connaît pas le secret. Rien n'est publié de lui-même : le rédacteur réécrit le brouillon, puis le
  publie.
- **Proposé, puis révisé.** Un bloc proposé au rédacteur — un brouillon écrit par un assistant, un texte offert par un
  autre joueur — empêche la publication de l'entrée tant que le rédacteur ne l'a pas accepté ou réécrit.
- **Des jets et des oracles dans le texte.** Un bloc est un texte, un jet, une réponse d'oracle, une amorce d'écriture
  ou un événement de la séance, que l'application produit chacun à sa façon.
- **Qui lit quoi.** Une entrée et chacun de ses blocs sont destinés à tous les lecteurs, au meneur de jeu et à
  l'auteur, ou à l'auteur seul ; un bloc peut aussi se cacher derrière un secret de la campagne. Un brouillon est lu
  par son auteur et le meneur de jeu seulement.
- **Relié au monde.** Un bloc nomme une page du monde de la campagne sous la forme `[[The Mill]]` ou `[[The Mill|the
  old mill]]` ; un répertoire que l'application fournit — un wiki, une liste de personnages — dit à quelle page mène
  chaque nom pour chaque lecteur.
- **À qui le tour d'écrire.** `WriterRotation` nomme le prochain rédacteur du résumé d'une séance à partir de la liste
  des membres et de ceux qui ont écrit jusqu'ici.
- **Exporté.** Chaque entrée qu'un lecteur voit, telle qu'il la voit : des tableaux pour du JSON, ou un seul document
  Markdown.
- **Modifié en toute sécurité.** Chaque changement nomme la version sur laquelle il a été fait : une entrée modifiée
  entre-temps est refusée, rien n'est conservé.

Les faits — une entrée rédigée, modifiée, publiée, retirée, supprimée — vont à un observateur, chacun une seule fois,
par identifiants seulement ; la publication porte le genre et l'auteur, afin qu'un écouteur récompense le rédacteur
d'un résumé.

C'est une bibliothèque PHP simple, bâtie sur `tilttek/player-knowledge` : un service, des objets-valeur, des ports et un
magasin gardé en mémoire pour les tests.

## État

| Partie | État |
|---|---|
| `Entry`, `Genre`, `EntryState`, `Audience` : les entrées, leur genre, leur sujet, leur public et leur état | Implémenté et testé |
| `Block`, `BlockKind`, `BlockOrigin` : les blocs, leur type, leur public, leur secret et leur origine | Implémenté et testé |
| `Mentions`, `Mention` : `[[Name]]` et `[[Name\|text shown]]` lus en une seule passe | Implémenté et testé |
| `Journal` : rédiger, assembler, retitrer, écrire, accepter, publier, retirer, supprimer, lire, chronologie | Implémenté et testé |
| `Reader`, `EntryView`, `BlockView`, `Segment` : une entrée telle qu'un lecteur la voit | Implémenté et testé |
| `WriterRotation` : le prochain rédacteur du résumé d'une séance | Implémenté et testé |
| `Export\MarkdownExport` : un seul document Markdown des entrées qu'un lecteur voit | Implémenté et testé |
| `Store\InMemoryJournalStore` : le magasin des tests | Implémenté et testé |
| `tilttek/journal-bundle` : le bundle Symfony, son magasin Doctrine, ses événements et l'effacement d'un membre | Implémenté et testé |
| Les pages et l'éditeur des entrées | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Le journal](doc/fr/journal.md) | Les genres, les entrées, les blocs, les publics, les brouillons, les révisions, les lecteurs, les mentions et les exports. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, le répertoire, la source d'événements, l'observateur et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `JournalExceptionInterface` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque, sa cible de fuzzing et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\Journal\Block;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Reader;
use Tilttek\PlayerKnowledge\Perspective;

$journal = new Journal($store, $knowledge, $pages, $events, $observer);
$writer = new Reader('ana', $knowledge->snapshot('campaign-7', Perspective::atTable('mira', 'ana')));

$draft = $journal->assemble('summary-12', 'session-12', 'The siege of the mill', $writer);
$entry = $journal->write('summary-12', $draft->version, [
    new Block('b1', 'We held [[The Mill|the mill]] until dawn.'),
    ...$draft->blocks,
]);
$journal->publish('summary-12', $entry->version, $clock->now());

$view = $journal->read('summary-12', new Reader('bo', $knowledge->snapshot('campaign-7', Perspective::atTable('rook', 'bo'))));
// Bo sees the blocks he may see, and a link to the mill if its page is one he may see.
```

## Prérequis

PHP 8.5 ou une version plus récente, avec l'extension `mbstring`, et `tilttek/player-knowledge`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
