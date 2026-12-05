<!-- phil-dev source-sha256=873bb35c7838cd0a0a1b7390e78c6aec6e33d3306f248c3c2f867638595aaac8 -->
# tilttek/gm-screen

**Tenez un écran de maître de jeu pour chaque campagne : des panneaux de règles, de tables de référence, d'états et de
notes, dans l'ordre où le maître de jeu les place.**

tilttek/gm-screen tient l'écran que regarde un maître de jeu pendant la partie : un ou plusieurs par campagne, chacun
formé des panneaux qu'il choisit — les règles qu'il oublie sans cesse, les tables de réaction et de moral, les états de
son système, une note sur les plans du vilain. Il ne connaît aucun système de jeu : les tables et les états vivent dans
leurs propres catalogues, et un panneau les nomme par leurs clés.

- **Quatre sortes de panneaux.** Des règles, écrites par le maître de jeu et jamais vides ; une note libre, vide ou
  non ; des tables de référence, nommées par leurs clés dans l'index des tables ; des états, nommés par leurs
  identifiants dans l'index des états.
- **Placés, non numérotés.** Un panneau va avant ou après un autre panneau, par sa clé, ou garde sa place parmi les
  autres. Les panneaux placés du même côté d'un panneau gardent l'ordre où ils ont été donnés ; un placement qui nomme
  un panneau que l'écran n'a pas, ou des placements qui bouclent, sont refusés.
- **Des entrées vérifiées par des ports.** Une table ou un état est vérifié auprès de son index la première fois qu'un
  panneau le nomme ; une entrée disparue plus tard de son catalogue ne bloque pas l'écran, et la vue dit au maître de
  jeu lesquelles manquent. Des adaptateurs lisent un `TableCatalogue` de `tilttek/reference-tables` et un
  `ConditionCatalogue` de `tilttek/conditions`.
- **Borné.** 48 panneaux par écran, 64 entrées par panneau, 20 000 caractères de texte par panneau, des titres d'une
  seule ligne.

Le service est la seule façon de changer un écran, et seul son maître de jeu le change, le cède, le supprime et le voit.
Chaque changement se fait sur la version lue, que le magasin conserve, puis est annoncé à un observateur, par
identifiants seulement. Le service ne garde aucun état entre les appels.

C'est une bibliothèque PHP simple : un service, des objets-valeurs, des ports, deux adaptateurs et un magasin gardé en
mémoire pour les tests.

## État

| Partie | État |
|---|---|
| `Screen`, `Panel`, `PanelKind`, `Placement`, `Side` : l'écran et ses panneaux, bornés et vérifiés d'un bloc | Implémenté et testé |
| L'ordre des panneaux d'après leurs placements, avant ou après un autre panneau | Implémenté et testé |
| `GmScreens` : créer, changer d'un bloc, ajouter, changer, placer et retirer un panneau, céder, supprimer, lire | Implémenté et testé |
| `View\ScreenView` : les panneaux dans l'ordre montré, avec les entrées que leur index n'a plus | Implémenté et testé |
| `Contract\TableIndex` et `Contract\ConditionIndex`, avec les adaptateurs vers `tilttek/reference-tables` et `tilttek/conditions` | Implémenté et testé |
| `Store\InMemoryScreenStore` : le magasin des tests | Implémenté et testé |
| Un bundle Symfony : le magasin Doctrine, les index tirés des catalogues, un affichage Stimulus et un écran imprimé | Non commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Écrans et panneaux](doc/fr/screens.md) | Les panneaux et leurs sortes, les placements et l'ordre montré, le service, les entrées et la vue. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, les index et leurs adaptateurs, l'observateur et ses événements. |
| [Exceptions](doc/fr/exceptions.md) | `GmScreenException` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests et les bancs d'essai de la bibliothèque. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\GmScreen\Adapter\ConditionsIndex;
use Tilttek\GmScreen\Adapter\ReferenceTablesIndex;
use Tilttek\GmScreen\GmScreens;
use Tilttek\GmScreen\Panel;
use Tilttek\GmScreen\Placement;
use Tilttek\GmScreen\Screen;

$screens = new GmScreens(
    $store,                                          // your Contract\ScreenStore
    new ReferenceTablesIndex($tableCatalogue),       // a TableCatalogue of tilttek/reference-tables
    new ConditionsIndex($conditionCatalogue),        // a ConditionCatalogue of tilttek/conditions
    $observer,                                       // your Contract\ScreenObserver, or null
);

$screens->create(new Screen('screen-1', 'campaign-1', 'member-1', 'The sunken keep', [
    Panel::rules('cover', 'Cover', "Half cover: +2 to AC.\nThree-quarters cover: +5 to AC."),
    Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::before('cover')),
    Panel::conditions('states', 'Conditions', ['prone', 'frightened']),
    Panel::note('villain', 'The villain', 'Wants the bell, not the town.'),
]));

$screens->movePanel('screen-1', 'villain', Placement::after('combat'), 'member-1');

$view = $screens->view('screen-1', 'member-1');     // combat, villain, cover, states
// send $view->toArray() to the page; $view->panels[0]->missing lists the tables gone from the catalogue
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `ext-mbstring`, `tilttek/reference-tables` et `tilttek/conditions`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
