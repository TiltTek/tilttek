<!-- phil-dev source-sha256=48edeca9957e9e8b3b8edf295c4331b4bf2dacf4e0007970df387459a42b78d2 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les feuilles | Implémentez `Contract\SheetStore`, et passez-le à `CharacterSheets`. |
| Donner les règles de chaque système | Implémentez `Contract\RuleBook`, ou passez un `Rules\StaticRuleBook`, à `CharacterSheets`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\SheetObserver`, et passez-le à `CharacterSheets`. |
| Calculer une feuille sans le service | Appelez `SheetCalculator::compute()` avec la feuille et ses règles. |
| Dire qui peut changer une feuille | Vérifiez-le dans l'application avant d'appeler `CharacterSheets`. |

## Le magasin

`Contract\SheetStore` garde les feuilles, chacune à une version :

- `sheet()` en donne une par son identifiant, ou null ;
- `save()` en garde une à la version suivante et la retourne. Une feuille à la version 0 est nouvelle, et le magasin
  n'en a aucune de son identifiant ; toute autre n'est gardée que si le magasin la tient à cette version, et
  `SheetConflict` est levée sinon, rien n'étant gardé ;
- `delete()` en efface une quand le magasin la tient à sa version, et lève `SheetConflict` sinon, rien n'étant effacé.

Deux onglets changent la même feuille et lisent tous deux la version 7 : le premier enregistrement garde la version 8,
et le second est refusé avec `SheetConflict`. Le changement est refait sur ce qu'on relit.

`Store\InMemorySheetStore` les garde en mémoire, tant que l'objet dure : il est fait pour les tests. Une application les
garde dans sa base de données. Une feuille tient des chaînes, des entiers et ses objets — chacun des chaînes, des
entiers, un booléen et une table d'entiers par statistique —, ses charges dépensées, une table d'entiers par réserve, et
ses champs de campagne, une table par campagne de tables de chaînes, d'entiers et de booléens par clé. `delete()` efface
la feuille avec tout ce qu'elle tient : une application n'en garde aucune copie ailleurs, afin qu'un membre qui demande
d'effacer un personnage obtienne sa réponse.

## Le livre de règles

`Contract\RuleBook::rules()` donne les `SheetRules` d'un système, ou null quand l'application n'en connaît aucune ; une
feuille d'un système sans règles ne peut être ni créée ni calculée. Les règles tiennent le système et ses formules
analysées : une application les construit une fois — à partir des systèmes que lit `tilttek/rpg-systems` et des formules
qu'elle garde dans sa configuration — et ne garde aucun état entre les requêtes, hors d'elles.

## L'observateur et ses événements

`Contract\SheetObserver::notify()` est informé de chaque fait une fois la feuille gardée, par identifiants seulement :

| Événement | Quand | Porte |
|---|---|---|
| `Event\SheetCreated` | Une feuille a été créée. | le propriétaire |
| `Event\SheetChanged` | Son nom, un attribut, son niveau, son équipement, ses charges ou un champ de campagne a changé. | le `Change` |
| `Event\CampaignJoined` | La feuille a rejoint une campagne. | la campagne |
| `Event\CampaignLeft` | La feuille a quitté une campagne, dont les champs ont été effacés. | la campagne |
| `Event\SheetDeleted` | La feuille a été effacée. | |

Tout événement implémente `Event\SheetEvent`, dont `sheet` est un identifiant. Un changement qui ne change rien ne garde
rien et n'informe de rien. `SheetChanged` dit ce qui a changé, jamais sa valeur : une application envoie un message avec
les seuls identifiants, et le *handler* lit la feuille dans le magasin.

## Qui peut faire quoi

`CharacterSheets` ne sait pas qui l'appelle. L'application vérifie avant chaque appel que le membre le peut : le
propriétaire change sa feuille ; le maître de jeu d'une campagne que la feuille a rejointe fixe les champs de cette
campagne et lit la feuille calculée ; personne d'autre ne le peut, par défaut.
