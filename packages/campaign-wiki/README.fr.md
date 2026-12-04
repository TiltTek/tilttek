<!-- phil-dev source-sha256=878da921d2424848048700993abf7d62806861308a37779d4dbca3109db4e83a -->
<!-- phil-dev source-sha256=0 -->
# tilttek/campaign-wiki

**Le monde d'une campagne dans un seul wiki : des pages liées en tapant leur nom, des secrets du maître de jeu
cachés par bloc ou par page jusqu'à leur révélation, et chaque page lue comme un joueur la voit.**

tilttek/campaign-wiki garde les pages qui décrivent le monde d'une campagne — ses personnages, ses lieux, ses factions,
ses objets, son savoir et ses événements — et lit chacune pour un seul lecteur à la fois, selon ce que ce lecteur sait.
Ce qu'un personnage sait vient de `tilttek/player-knowledge` : un bloc secret du wiki est un de ses secrets.

- **Lié par le nom.** Un bloc nomme une autre page ainsi, `[[Duke Orlo]]`, ou `[[Duke Orlo|the duke]]` pour montrer un
  autre texte ; chaque page a un titre et jusqu'à 16 autres noms, uniques dans la campagne, comparés sans égard à la
  casse, aux espaces ni à la façon dont un accent a été tapé. Une mention d'un nom qu'aucune page ne porte encore
  s'affiche au maître de jeu, qui peut l'écrire.
- **Mentionné dans.** Chaque page liste les pages qui la mentionnent, dans la mesure où son lecteur les voit.
- **Des secrets par bloc et par page.** Un bloc, ou la page entière, est caché derrière un secret de la campagne : un
  lecteur qui ne le connaît pas ne voit jamais le bloc, ni un lien vers la page ; une page secrète répond comme une
  page qui n'existe pas.
- **Comme un joueur la voit.** Le maître de jeu lit une page avec l'instantané d'un joueur pour vérifier ce qu'elle lui
  montre.
- **Où une page apparaît.** Une page note les séances, les aide-mémoire ou les résumés où elle apparaît, chacun
  facultativement derrière un secret, pour que le journal de la campagne y renvoie.
- **Exporté en entier.** Chaque page qu'un lecteur voit, comme il la voit : des tableaux pour JSON, ou un seul document
  Markdown.
- **Modifié sans risque.** Chaque changement nomme la version sur laquelle il est fait ; une page modifiée entretemps
  est refusée, rien n'est conservé.

Les faits — une page créée, modifiée, retirée, une apparition ajoutée ou reprise — vont à un observateur, chacun une
seule fois, par identifiants seulement.

C'est une bibliothèque PHP simple, bâtie sur `tilttek/player-knowledge` : un service, des objets-valeur, des ports et un
magasin gardé en mémoire pour les tests.

## État

| Partie | État |
|---|---|
| `Page`, `PageKind`, `Block` : les pages, leurs noms, leurs blocs et leurs secrets | Implémenté et testé |
| `Mentions`, `Mention` : `[[Name]]` et `[[Name\|text shown]]` lus en une seule passe | Implémenté et testé |
| `Wiki` : créer, renommer, écrire, cacher, retirer, faire apparaître, lire, indexer, résoudre, mentionné dans, apparitions, exporter | Implémenté et testé |
| `PageView`, `BlockView`, `Segment`, `PageLink` : une page comme un lecteur la voit | Implémenté et testé |
| `Export\MarkdownExport` : un document Markdown des pages qu'un lecteur voit | Implémenté et testé |
| `Store\InMemoryWikiStore` : le magasin des tests | Implémenté et testé |
| Un bundle Symfony avec son magasin Doctrine, ses pages et son éditeur | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Le wiki](doc/fr/wiki.md) | Les pages, les noms, les mentions, les secrets, les lecteurs, les apparitions et les exports. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, l'observateur et ses événements, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `CampaignWikiExceptionInterface` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque, sa cible de fuzzing et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\CampaignWiki\Block;
use Tilttek\CampaignWiki\PageKind;
use Tilttek\CampaignWiki\Wiki;
use Tilttek\PlayerKnowledge\Perspective;

$wiki = new Wiki($store, $knowledge, $observer);

$wiki->create('duke', 'campaign-7', 'Duke Orlo', PageKind::Person, ['The Duke']);
$wiki->write('duke', 1, [
    new Block('b1', 'Rules [[The Inn|the old inn]] from his tower.'),
    new Block('b2', 'Feeds at night.', secret: 'duke-ghoul'),
]);

$page = $wiki->read('duke', $knowledge->snapshot('campaign-7', Perspective::inCharacter('bo')));
// Bo sees the first block only, and a link to the inn if the inn's page is one he may see.
```

## Prérequis

PHP 8.5 ou une version plus récente, avec les extensions `intl` et `mbstring`, et `tilttek/player-knowledge`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
