<!-- phil-dev source-sha256=14e3468e0109dc97a57f63ad758881b637f7456ecf0e42a8551368403f515149 -->
# tilttek/minis-tracker

**Des figurines, de la boîte à l'étagère : achetées, montées, sous-couchées, peintes et soclées.**

tilttek/minis-tracker est une bibliothèque PHP. Un membre garde les figurines qu'il a achetées, compte où en est chaque
figurine d'une boîte sur son chemin de la grappe à l'étagère, garde des photos du chemin, et voit jusqu'où la pile a
avancé.

- **Achetées ensemble** : une entrée est faite des figurines achetées ensemble, une boîte ou un blister, avec le jour
  de l'achat et sa provenance. Une boîte peut arriver déjà montée ou peinte.
- **Cinq étapes, comptées** : en grappe, montée, sous-couchée, peinte, soclée. Chaque étape compte ses figurines, dont
  la somme est toujours celle de la boîte ; les figurines avancent ensemble, ou reculent, une figurine décapée par
  exemple.
- **La pile comme un progrès** : la part des figurines peintes, et la part du travail fait, où chaque étape atteinte
  compte — monter une boîte fait aussi avancer la pile. L'historique des passages dit combien de figurines ont été
  peintes ce mois-ci.
- **Des photos du chemin** : une photo pour une étape, gardée là où l'application la range, avec le nom de qui a fait
  le travail.
- **Reliées, jamais copiées** : une entrée nomme son armée de tilttek/wargame-army et ses recettes de
  tilttek/paint-recipes par leurs identifiants ; aucun catalogue sous licence n'est copié.
- **Au propriétaire** : seul le propriétaire change une entrée, ajoute ses photos et lit son historique ; les autres
  voient une entrée et ses photos une fois partagée. Rien ne classe les membres les uns contre les autres.
- **Borné et vérifié** : 10 000 entrées par membre, 1 000 figurines par entrée, 50 photos et 20 recettes par entrée ;
  un magasin qui enregistre une entrée par-dessus la révision lue ; passé au fuzz.

## État

| Partie | État |
|---|---|
| `Stage`, `Progress`, `Miniature`, `Photo`, `StageChange` : les valeurs | Implémenté et testé |
| `MinisTracker` : ajout, passages, liens, partage, photos, progrès et historique | Implémenté et testé, passé au fuzz |
| `Store\InMemoryMinisStore` : le magasin des tests | Implémenté et testé |
| Le bundle : un magasin Doctrine, la collection à l'écran, le téléversement des photos | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [La collection](doc/fr/collection.md) | Les entrées, les étapes, le progrès, l'historique, les photos, les liens et le partage. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/minis-tracker
```

```php
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\MinisTracker;
use Tilttek\MinisTracker\Stage;

$tracker = new MinisTracker($store);

$tracker->add(new Miniature('box-1', 'member-ana', 'Skeleton warriors', 20, new DateTimeImmutable('2026-11-20')));
$tracker->move('box-1', Stage::Unassembled, Stage::Primed, 10, $today, 'member-ana');
$tracker->move('box-1', Stage::Primed, Stage::Painted, 4, $today, 'member-ana');

$tracker->progress('member-ana', 'member-ana')->percentDone(); // 30
$tracker->reached('member-ana', Stage::Painted, $firstOfMonth, $firstOfNextMonth, 'member-ana'); // 4
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
