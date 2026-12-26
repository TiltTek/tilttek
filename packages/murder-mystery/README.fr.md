<!-- phil-dev source-sha256=24cb3fe5264c7dd8bcb1c647d3d34be2ef0c5c3941f48208dc423966904e77a9 -->
# tilttek/murder-mystery

**Les soirées de meurtre et mystère : rôles, livrets par tour, indices, accusations et dénouement.**

tilttek/murder-mystery est une bibliothèque PHP. Un hôte anime une soirée d'un scénario de meurtre et mystère : les
invités choisissent leur rôle, chaque tour ouvre une partie de chaque livret et ses indices, l'hôte remet les indices
que le scénario lui laisse, puis chaque invité nomme le coupable avant que l'hôte révèle la solution.

- **Un scénario** : les personnages, chacun avec ce que tous les invités en savent et un livret découpé en tours ; les
  indices ; les armes et les mobiles qu'un invité peut nommer ; la solution. Un personnage peut être facultatif, pour
  que la soirée commence sans lui.
- **Les rôles selon les souhaits** : chaque invité choisit le rôle qu'il veut, jamais un rôle distribué selon le genre ;
  à partir de leurs souhaits, la bibliothèque propose une distribution, les premiers souhaits d'abord, que l'hôte garde
  ou change.
- **Retardataires et remplacements** : pendant la soirée, l'hôte donne à un retardataire un rôle facultatif encore
  libre, ou le rôle d'un invité parti à un nouveau venu, qui ne lit que ce rôle.
- **Les livrets par tour** : chaque tour ouvre la partie suivante de chaque livret au signal de l'hôte ; l'hôte imprime
  chaque livret au complet avant la soirée.
- **Un guide pour l'hôte** : une ouverture à lire à voix haute, et pour chaque tour ce qui s'y passe et quand avancer,
  sans la solution.
- **Les indices au bon moment** : un indice arrive à l'ouverture de son tour, ou quand l'hôte le remet, à tous les
  invités ou au joueur d'un seul personnage.
- **L'accusation, puis le dénouement** : chaque invité nomme le coupable, et l'arme et le mobile quand le scénario les
  demande ; il peut changer d'avis jusqu'à ce que l'hôte révèle la solution et qui avait vu juste.
- **Sur tilttek/puzzle-builder** : un mystère est un scénario de puzzle-builder dont la finale est l'accusation, ouverte
  par l'hôte ; les énigmes de la soirée, une lettre codée ou un coffret verrouillé, sont des énigmes du même scénario.
- **À chaque invité les siens** : un invité ne lit que son propre livret et les indices qu'il a reçus ; personne ne voit
  l'accusation d'un autre, ni la solution, avant le dénouement ; un membre qui ne prend pas part à une soirée ne voit
  pas qu'elle existe.
- **Borné et vérifié** : 10 tours, 50 personnages, 200 indices et 50 armes et mobiles par mystère ; un magasin qui
  enregistre une soirée par-dessus la révision lue ; passé au fuzz.

## État

| Partie | État |
|---|---|
| `Character`, `Clue`, `Accusation`, `HostGuide`, `Mystery` : le scénario | Implémenté et testé |
| `Party`, `PartyStage`, `Booklet`, `Reveal` : la soirée | Implémenté et testé |
| `MurderMystery` : distribution, retardataires et remplacements, tours, indices, accusations et dénouement | Implémenté et testé, passé au fuzz |
| `Store\InMemoryMysteryStore` : le magasin des tests | Implémenté et testé |
| Le bundle : un magasin Doctrine, les livrets à l'écran et à l'impression | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [La soirée](doc/fr/evening.md) | Le scénario, la distribution, les tours, les indices, les accusations et le dénouement. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/murder-mystery
```

```php
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\MurderMystery;
use Tilttek\MurderMystery\Party;

$mysteries = new MurderMystery($store);
$mysteries->addMystery($manor); // a Mystery: characters, clues, weapons, motives and the solution

$mysteries->plan(new Party('evening', 'manor', 'host'));
$mysteries->cast('evening', 'ana', 'cook', 'host');
$mysteries->cast('evening', 'bob', 'butler', 'host');
$mysteries->start('evening', 'host');

$mysteries->booklet('evening', 'ana', 'ana')->parts; // the first part of the cook's booklet
$mysteries->nextRound('evening', 'host');            // after the last round, the accusations open

$mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'bob');
$mysteries->reveal('evening', 'host')->rightGuests(); // ['bob']
```

## Prérequis

PHP 8.5 ou une version plus récente, et tilttek/puzzle-builder.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
