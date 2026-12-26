<!-- phil-dev source-sha256=396b4001da12c567a78e413599c6a3065844c74eb5397bff07985b1b1575c6c9 -->
# tilttek/spotlight

**Le temps de jeu partagé entre les joueurs d'une table, et qui attend son tour.**

tilttek/spotlight tient un compte discret de la scène à une table de jeu : qui la tient en ce moment, combien de temps
chaque joueur l'a tenue, depuis combien de temps date sa dernière scène, et qui attend avec la main levée. Le meneur de
jeu le lit, seul par défaut, pour répartir le temps de jeu ; la table voit qui tient la scène et la file d'attente.

- **La scène.** Donnée à un joueur, reprise pour une scène de tout le groupe, passée au prochain joueur qui devrait
  l'avoir : la première main levée, sinon le joueur qui l'a tenue le moins, celui qui attend depuis le plus longtemps à
  temps égal.
- **La file d'attente.** Un joueur lève la main d'un seul geste et attend premier arrivé, premier servi ; lui donner la
  scène le sort de la file.
- **Les parts.** Le temps de chaque joueur, ses scènes et sa part du temps de la table, et s'il est en retard : sous une
  fraction de la part équitable une fois que la table a compté assez de temps — la moitié de cette part après dix
  minutes, par défaut.
- **La campagne.** Les mêmes parts sur toutes les séances, pour le meneur de jeu : un joueur un peu en retrait chaque
  fois ne se voit que sur la durée. Des faits à côté d'un partage égal, sans classement.
- **Pauses et sièges.** La table met le compte en pause et le reprend ; un joueur s'assoit au dernier siège ou part avec
  son compte ; une table fermée ne change plus.
- **Qui voit quoi.** Les comptes sont pour le meneur de jeu par défaut ; une table qui veut les montrer les montre à
  tout le monde.

Le service lit l'heure d'une horloge PSR-20 et de rien d'autre ; il n'écoute jamais les joueurs. Les faits d'une
table — ouverte, une scène donnée ou terminée, une main levée ou baissée, mise en pause, reprise, un joueur arrivé ou
parti, fermée — vont à un observateur, chacun une fois, par identifiants seulement.

C'est une bibliothèque PHP simple : un service, des objets-valeurs, des ports et un magasin gardé en mémoire pour les
tests.

## État

| Partie | État |
|---|---|
| `Table`, `PlayerShare`, `Visibility`, `FairnessPolicy` : une table et les comptes de ses joueurs, bornés et vérifiés | Implémenté et testé |
| `Spotlight` : ouvrir, donner, donner au suivant, reprendre, lever et baisser la main, mettre en pause, reprendre, joindre, quitter, fermer | Implémenté et testé |
| `View\SpotlightView` et `View\PlayerSpotlight` : les parts pour le meneur de jeu, et ce que voit la table | Implémenté et testé |
| `View\CampaignView` et `View\PlayerCampaign` : les parts sur les séances d'une campagne | Implémenté et testé |
| `Store\InMemoryTableStore` : le magasin des tests | Implémenté et testé |
| Un bundle Symfony : le magasin Doctrine, Mercure et un affichage Stimulus | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le branchement. |
| [Scènes et parts](doc/fr/scenes.md) | La scène, la file d'attente, le prochain joueur, les pauses, les sièges, la fermeture, les parts et qui les voit. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, l'observateur et ses événements, l'horloge, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `SpotlightException` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\Spotlight\Spotlight;

$spotlight = new Spotlight($store, $clock, $observer);       // your TableStore, a PSR-20 clock, an observer

$spotlight->open('table-4', ['player-1', 'player-2', 'player-3']);
$spotlight->give('table-4', 'player-1');                     // player 1 has the scene
$spotlight->raiseHand('table-4', 'player-3');                // player 3 waits
$spotlight->giveNext('table-4');                             // the scene goes to player 3
$spotlight->release('table-4');                              // a scene of the whole group

$view = $spotlight->view('table-4');
$view->toArray();                                            // for the game master: times, shares, who is behind
$view->toTableArray();                                       // for the table: who holds the scene, and the queue
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `psr/clock`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
