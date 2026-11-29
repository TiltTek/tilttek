<!-- phil-dev source-sha256=b897051059b24afe3449797d955aaeee4d6f5b5b46ecb3cba58999e1aa030778 -->
# tilttek/character-retirement

**Quand un personnage prend sa retraite, meurt ou est perdu : sa fiche figée telle qu'elle était, la cause, l'épitaphe
que son joueur écrit, le mémorial de sa campagne, et un moyen de revenir.**

tilttek/character-retirement met fin à l'histoire d'un personnage dans une campagne sans la perdre. La fiche vient de
`tilttek/character-sheet` : à la fin, la bibliothèque en fige une copie — attributs, toutes les valeurs que ses règles
dérivent, les charges restantes, l'équipement, les champs que la campagne a gardés — et la fiche elle-même continue de
vivre, intacte.

- **Une fin.** Un personnage a pris sa retraite, est mort ou a été perdu — disparu, capturé, son sort inconnu — dans une
  campagne que sa fiche avait rejointe, à une date et lors d'une session. Sa cause et son épitaphe sont écrites par des
  personnes, jamais générées.
- **Privée par défaut.** Une fin est lue par son propriétaire et le maître de jeu ; son propriétaire la partage avec la
  campagne ou avec le public quand il le choisit.
- **Le mémorial.** Les fins ouvertes d'une campagne, la plus récente d'abord, par pages, chaque lecteur ne lisant que ce
  que sa visibilité permet.
- **Un moyen de revenir.** Un personnage ressuscité, sorti de sa retraite ou retrouvé revient : sa fin quitte le
  mémorial et reste dans l'historique de sa fiche, et le personnage continue à partir de sa fiche. Il peut finir de
  nouveau plus tard.
- **Rien à gagner.** Aucun point, insigne ni récompense n'accompagne une mort : un outil de jeu ne donne rien pour la
  perte d'un personnage.

Les faits d'une fin — terminée, modifiée, revenue, effacée — vont à un observateur, chacun une seule fois, par
identifiants seulement. Une fiche ou un membre effacé emporte ses fins avec lui.

C'est une simple bibliothèque PHP : un service, des objets-valeurs, des ports et un magasin gardé en mémoire pour les
tests. Sa seule dépendance est `tilttek/character-sheet`, qui garde les fiches.

## État

| Partie | État |
|---|---|
| `FrozenSheet` : une fiche telle qu'elle était, calculée par ses règles, écrite en valeurs simples et relue vérifiée | Implémenté et testé |
| `Ending`, `Fate`, `Visibility` : une fin, sa cause, son épitaphe, sa session, sa visibilité et son retour, bornés et vérifiés | Implémenté et testé |
| `CharacterEndings` : terminer, cause, épitaphe, partager, ramener, historique, retirer, oublier une fiche ou un propriétaire | Implémenté et testé |
| `Viewer` et le mémorial : les fins ouvertes d'une campagne qu'un lecteur lit, la plus récente d'abord, par pages | Implémenté et testé |
| `Store\InMemoryEndingStore` : le magasin des tests | Implémenté et testé |
| Un bundle Symfony avec son magasin Doctrine et ses pages | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le branchement. |
| [Fins](doc/fr/endings.md) | Terminer un personnage, la fiche figée, la cause et l'épitaphe, la visibilité, le mémorial, le retour, l'oubli. |
| [Points d'extension](doc/fr/extension-points.md) | Le magasin, l'observateur et ses événements, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `CharacterRetirementExceptionInterface` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque, sa cible de fuzzing et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\CharacterRetirement\CharacterEndings;
use Tilttek\CharacterRetirement\Fate;
use Tilttek\CharacterRetirement\Viewer;
use Tilttek\CharacterRetirement\Visibility;

$endings = new CharacterEndings($store, $sheets, $observer);   // $sheets: a CharacterSheets of tilttek/character-sheet

$endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $clock->now(), 'Fell at the bridge of Kel', 'session-12');
$endings->writeEpitaph('ending-1', "Here lies Wren,\nwho held the bridge.");
$endings->share('ending-1', Visibility::Campaign);

$endings->memorial('campaign-7', Viewer::member('member-2'));  // Wren's ending, frozen sheet and epitaph
$endings->current('sheet-1');                                  // the open ending: the character is out of play

$endings->bringBack('ending-1', $clock->now());                // raised: out of the memorial, back in play
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `tilttek/character-sheet` 0.1.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
