<!-- phil-dev source-sha256=d2525a71e0f74f034a75fec84b1f2d25a563c723ed993dff3bd162688e12bda3 -->
# tilttek/table-presence

**Qui est à une table en ligne, absent ou en pause, et le statut propre de la table.**

tilttek/table-presence dit aux membres d'une table de jeu en ligne qui est là avec eux. Un membre compte une seule fois,
peu importe le nombre d'onglets ou d'appareils qu'il ouvre ; un rechargement ou une courte coupure n'est pas un départ ;
et la table apprend qu'une personne est arrivée ou partie une fois par séjour, jamais à chaque battement.

- **Des connexions, comptées une fois.** Chaque onglet envoie un battement ; un membre est à la table tant qu'une de
  ses connexions est vivante, puis pendant un délai de grâce après la fermeture ou le silence de la dernière — 45
  secondes de délai d'expiration et 20 de grâce, par défaut.
- **Ce que dit un membre.** Ici, loin de l'écran, ou en pause avec les minutes avant son retour prévu. C'est le membre
  qui choisit : le silence ne rend jamais personne « absent ».
- **Qui voit qui.** Chaque membre montre sa présence à toute la table, au maître de jeu et aux assistants seulement, ou
  à personne ; un membre caché d'un observateur, ou qui l'a bloqué, est hors ligne pour lui, jamais « caché ». Aucun
  moment de dernière connexion n'est jamais montré.
- **Le statut de la table.** En rassemblement, en jeu, en suspens ou en pause, avec une courte étiquette comme
  « Scène 3 ».
- **Effaçable.** La présence d'un membre est effacée sur demande ; un membre qui part est de nouveau là à son séjour
  suivant.

Le service lit l'heure d'une horloge PSR-20 et de rien d'autre. Les faits d'une table — ouverte, un membre admis,
arrivé, parti, retiré, sa disponibilité ou sa visibilité changée, sa présence effacée, le statut changé, fermée —
vont à un observateur, chacun une fois, par identifiants seulement.

C'est une bibliothèque PHP simple : un service, des objets-valeurs, des ports et un magasin gardé en mémoire pour les
tests.

## État

| Partie | État |
|---|---|
| `Table`, `Member`, `Connection`, `PresencePolicy` : une table et la présence de ses membres, bornée et vérifiée | Implémenté et testé |
| `Presence` : ouvrir, admettre, retirer, connecter, déconnecter, balayer, disponibilité, visibilité, statut, effacer, fermer | Implémenté et testé |
| `View\PresenceView` et `View\MemberPresence` : la présence telle que chaque observateur peut la voir | Implémenté et testé |
| `Store\InMemoryPresenceStore` : le magasin des tests | Implémenté et testé |
| Un bundle Symfony : le magasin Doctrine, Mercure, le balayage planifié et un battement Stimulus | Non commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Présence](doc/fr/presence.md) | Les membres, les connexions, le délai de grâce, le balayage, la disponibilité, la visibilité, le statut de la table, l'effacement et la fermeture. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, l'observateur et ses événements, la liste de blocage, l'horloge, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `PresenceException` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\TablePresence\Availability;
use Tilttek\TablePresence\Presence;
use Tilttek\TablePresence\Role;
use Tilttek\TablePresence\TableStatus;

$presence = new Presence($store, $clock, $observer);       // your PresenceStore, a PSR-20 clock, an observer

$presence->open('table-4', ['gm-1' => Role::GameMaster, 'player-1' => Role::Player, 'player-2' => Role::Player]);
$presence->connect('table-4', 'player-1', 'tab-a');        // player 1 arrives; each heartbeat calls it again
$presence->setAvailability('table-4', 'player-1', Availability::OnBreak, 10);
$presence->setStatus('table-4', TableStatus::Playing, 'Scene 3');
$presence->disconnect('table-4', 'player-1', 'tab-a');     // still there through the grace delay
$presence->sweep('table-4');                               // every few seconds: who left

$presence->view('table-4', 'player-2')->toArray();         // what player 2 may see
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `psr/clock`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
