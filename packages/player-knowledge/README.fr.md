<!-- phil-dev source-sha256=533dc99e0de55f43f6e9e6b050764c1926acdaa5aed51f0fdddd1d47c7bd6583 -->
# tilttek/player-knowledge

**Ce que chaque personnage a appris, gardé à part de ce que son joueur sait : des secrets révélés à un personnage, à
quelques-uns ou à tous, datés, partagés en jeu, et tenus hors de toutes les pages de ceux qui ne les ont jamais
appris.**

tilttek/player-knowledge garde les secrets d'une campagne et ceux qui les connaissent. Le texte d'un secret vit
ailleurs — un bloc du wiki de la campagne, un secret de la préparation d'une séance, un document remis aux joueurs —:
la bibliothèque garde son titre, l'endroit où il vit, et chaque révélation.

- **Révélé par le maître de jeu.** Un secret est révélé à un personnage, à plusieurs, ou à tous les personnages de la
  campagne, y compris ceux qui se joindront plus tard ; chaque révélation est datée et dit qui l'a faite, comment — par
  le récit, par une découverte, par un document remis aux joueurs — et pendant quelle séance.
- **Personnage et joueur à part.** Un joueur peut savoir ce que son personnage ignore — une scène vue de l'autre côté
  de la table, une règle lue d'avance —: le maître de jeu la révèle au joueur, hors personnage. La page d'un joueur dit
  ce qu'il sait hors personnage et que son personnage ignore, pour qu'il n'agisse pas là-dessus en jeu.
- **Partagé en jeu.** Un personnage qui connaît un secret le raconte à d'autres ; la révélation nomme le personnage qui
  l'a raconté. Un personnage ne peut pas partager ce que seul son joueur sait.
- **Tenu hors de toutes les pages.** Un instantané de ce que sait une perspective est lu une fois par page, puis
  consulté pour chaque entrée affichée — un résumé de séance, un résultat de recherche, une notification —: une entrée
  qui nomme un secret que son lecteur ne connaît pas ne s'affiche jamais, titre compris.
- **Retiré et oublié.** Une révélation faite par erreur est retirée ; toutes les révélations faites à un membre qui est
  parti, ou à un personnage effacé, sont effacées dans toutes les campagnes.

Les faits — un secret enregistré, modifié, supprimé, révélé, une révélation retirée, un connaisseur oublié — vont à un
observateur, chacun une seule fois, par identifiants seulement.

C'est une bibliothèque PHP simple, sans dépendances : un service, des objets-valeurs, des ports et un magasin gardé en
mémoire pour les tests.

## État

| Partie | État |
|---|---|
| `Knower`, `Perspective` : personnages, joueurs, tous les personnages, tous les joueurs, et de qui une page lit le savoir | Implémenté et testé |
| `Secret`, `Origin`, `Revelation`, `Means` : un secret, l'endroit où vit son texte, et chaque révélation, datée | Implémenté et testé |
| `Knowledge` : enregistrer, retitrer, supprimer, révéler, partager, retirer, oublier, qui sait, ce qu'une perspective a appris | Implémenté et testé |
| `KnowledgeSnapshot` : ce qu'une perspective sait, lu une fois et consulté pour chaque entrée d'une page | Implémenté et testé |
| `Store\InMemoryKnowledgeStore` : le magasin des tests | Implémenté et testé |
| Un bundle Symfony avec son magasin Doctrine, son filtre Twig et la page de ce qu'un personnage sait | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le branchement. |
| [Savoir](doc/fr/knowledge.md) | Les secrets, les connaisseurs, les révélations, le partage, les perspectives, les instantanés et l'effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, l'observateur et ses événements, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `PlayerKnowledgeExceptionInterface` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque, sa cible de fuzzing et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\Means;
use Tilttek\PlayerKnowledge\Origin;
use Tilttek\PlayerKnowledge\Perspective;

$knowledge = new Knowledge($store, $observer);

$knowledge->record('duke-ghoul', 'campaign-7', 'The duke is a ghoul', new Origin('wiki-block', 'block-12'));
$knowledge->reveal('duke-ghoul', [Knower::character('wren')], $now, 'member-gm', Means::Discovered, 'session-4');
$knowledge->share('duke-ghoul', 'wren', ['ash'], $later, 'member-ana');

$snapshot = $knowledge->snapshot('campaign-7', Perspective::inCharacter('bo'));
$shown = $snapshot->filter($summaries, fn ($summary) => $summary->secrets); // Bo never sees the duke's entry
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
