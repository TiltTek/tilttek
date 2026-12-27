<!-- phil-dev source-sha256=d9119f2d9c9f888fd69ddcd5f54db2e21349037f8df2cca40dd64ceaa5a16cf0 -->
# tilttek/pbp

**Le jeu par messages, en fils de scène.**

tilttek/pbp est une bibliothèque PHP. Elle mène une partie de jeu de rôle jouée par messages écrits : le meneur ouvre un
fil pour chaque scène et y invite les joueurs qui en sont, les joueurs répondent au rythme que la table a annoncé, et
les dés écrits dans un message roulent à l'envoi.

- **Des fils de scène sur invitation** : le meneur ouvre une scène avec les joueurs qu'elle concerne, les invite et les
  retire tant qu'elle est ouverte ; un joueur lit et écrit seulement dans les scènes dont il est, le meneur dans toutes.
- **En personnage et hors personnage** : un message parle pour le personnage de son auteur, lié à sa fiche ; un geste
  montre ce que fait le personnage ; un message hors personnage est une discussion de table ; un chuchotement ne
  rejoint que ses destinataires et le meneur. Le meneur fait parler n'importe quel personnage non joueur, par son nom.
- **Des dés lancés à l'envoi** : chaque `[roll]1d20+5[/roll]` d'un message est lancé par tilttek/dice à l'envoi du
  message, et gardé avec chaque dé. Un message qui a lancé des dés n'est jamais modifié, et une modification ne lance
  rien.
- **Tours, rythme et absences** : une scène se joue librement ou à tour de rôle ; la partie annonce son rythme — un
  message par jour par défaut —, `pace()` dit qui la table attend et qui est en retard, et une absence déclarée passe
  le tour et empêche un joueur de compter en retard. Le meneur passe le tour d'un joueur silencieux.
- **Où en est l'histoire** : le meneur tient un court résumé de chaque scène, pour un joueur qui revient après des
  semaines.
- **Des scènes tranquilles archivées, puis reprises** : une scène tranquille depuis les jours que la partie permet est
  archivée avec son fil ; le meneur la rouvre, et le tour repart de ce moment.
- **Modération** : le meneur cache un message aux joueurs, avec sa raison ; une partie peut refuser tout message qui
  porte un lien ; un message peut partir en silence, sans notifier personne.
- **Borné et vérifié** : 50 joueurs et 1 000 scènes par partie, 20 absences à venir par membre, 20 participants et
  10 000 messages par scène, 20 jets par message ; un magasin qui enregistre une scène par-dessus la révision lue ;
  passé au fuzz.

## État

| Partie | État |
|---|---|
| `Game`, `Player`, `Absence`, `Scene`, `Post`, `Roll` : les valeurs | Implémenté et testé |
| `PlayByPost` : les joueurs, les scènes et leurs résumés, les messages, les tours, le rythme et l'archive | Implémenté et testé, passé au fuzz |
| `Turn`, `PaceStatus`, `PostKind`, `TurnMode`, `SceneStatus` | Implémenté et testé |
| `Store\InMemoryPbpStore` : le magasin des tests | Implémenté et testé |
| Le bundle : un magasin Doctrine, les fils à l'écran, les notifications et l'archivage planifié | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis et installation. |
| [Jeu par messages](doc/fr/play-by-post.md) | Parties et joueurs, scènes, messages et qui les lit, dés, tours, rythme et absences, l'archive. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/pbp
```

```php
use Tilttek\Pbp\Game;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\PlayByPost;
use Tilttek\Pbp\PostKind;
use Tilttek\Pbp\Scene;
use Tilttek\Pbp\TurnMode;

$pbp = new PlayByPost($store);

$pbp->createGame(new Game('night-falls', 'member-ana', 'Night falls', paceHours: 24));
$pbp->seat(new Player('night-falls', 'member-ben', 'sheet-brienne', 'Brienne', $now), 'member-ana');
$pbp->openScene(new Scene('the-inn', 'night-falls', 'The inn', $now, ['member-ben'], TurnMode::Ordered), 'member-ana');

$pbp->post('the-inn', 'member-ana', PostKind::InCharacter, 'What will it be?', $now, npc: 'The innkeeper');
$pbp->post('the-inn', 'member-ben', PostKind::InCharacter, 'An ale. [roll]1d20+2[/roll]', $later);

$thread = $pbp->thread('the-inn', 'member-ben');
$late = $pbp->pace('night-falls', $tomorrow);
```

## Prérequis

PHP 8.5 ou plus récent, et tilttek/dice.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
