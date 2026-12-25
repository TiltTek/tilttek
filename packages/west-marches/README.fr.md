<!-- phil-dev source-sha256=a97ae47e0c6e0683dd794c34f36e4f3ab8baee24364ceb8633ffd964ce8e4089 -->
# tilttek/west-marches

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/west-marches/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/west-marches)

**Les campagnes ouvertes avec plusieurs meneurs et des tables changeantes.**

tilttek/west-marches est une bibliothèque PHP. Elle mène une campagne à la manière des West Marches : pas de table fixe
ni de propriétaire unique du monde, mais un groupe de meneurs, un tableau où les joueurs proposent les sorties qu'ils
veulent jouer, des groupes qui changent d'une sortie à l'autre, et un compte rendu après chaque sortie, qui met le
registre à jour et découvre la carte commune.

- **Un groupe de meneurs** : le monde appartient au groupe ; n'importe quel meneur actif prend une sortie, la passe à un
  autre ou l'annule. Le groupe garde toujours un meneur actif, et un meneur passe ce qu'il tient avant de se retirer.
  Sa charge — sorties tenues, sorties menées — se lit d'un coup d'œil, et une limite facultative la répartit.
- **Un tableau des sorties** : un joueur propose une sortie, son but et la taille de son groupe ; un meneur la prend et
  fixe sa date ; le tableau montre les sorties prévues par date, puis les propositions qui attendent un meneur.
- **Des tables changeantes** : qui est libre ce jour-là inscrit un personnage. Un personnage est sur une seule sortie
  ouverte à la fois, un joueur amène un seul personnage, et le meneur d'une sortie n'y joue aucun personnage.
- **Une liste d'attente et des niveaux conseillés** : une fois le groupe complet, d'autres attendent une place, et le
  meneur choisit parmi eux en voyant quand chaque joueur a joué pour la dernière fois ; une sortie peut conseiller une
  plage de niveaux, qui ne refuse personne.
- **Un compte rendu avant que rien ne compte** : le meneur qui a mené la sortie écrit ce qui s'est passé, ce que chaque
  personnage en rapporte — or, niveaux, mort —, les régions trouvées, et des notes que les joueurs ne lisent pas. La
  sortie, le groupe et la carte changent d'un seul coup, ou pas du tout.
- **Des récompenses égales** : l'or et les niveaux donnés par chaque meneur, au total et par personnage, pour qu'aucun
  ne soit choisi parce qu'il donne plus.
- **Un registre et son histoire** : le niveau, l'or et l'état de chaque personnage après sa dernière sortie ; un
  personnage retiré ou passé à un autre joueur garde ses sorties passées, chacune avec qui le jouait alors.
- **Une carte commune qui se découvre** : des régions que les meneurs préparent, avec leur secret ; les joueurs voient
  une région dès qu'une sortie la trouve, avec la sortie qui l'a trouvée la première.
- **Des textes qui se corrigent** : les meneurs corrigent une coquille, ou retirent le nom d'une personne, dans le nom
  d'un personnage, une région, une sortie ou un compte rendu ; l'or, les niveaux et les morts déjà comptés ne bougent
  jamais.
- **Borné et vérifié** : 50 meneurs, 2 000 personnages, 2 000 régions, 10 000 sorties dont 200 ouvertes par campagne,
  des groupes de 12, 50 personnages en attente ; un magasin qui enregistre par-dessus la révision lue ; passé au fuzz.

## État

| Partie | État |
|---|---|
| `GameMaster`, `Character`, `Outing`, `Signup`, `CharacterOutcome`, `OutingReport`, `Region` : les valeurs | Implémenté et testé |
| `WaitingCharacter`, `GameMasterRewards` : qui attend une place, ce que chaque meneur a donné | Implémenté et testé |
| `WestMarches` : le groupe, le registre, le tableau, les comptes rendus, la carte et les corrections | Implémenté et testé |
| `MapRegion`, `GameMasterLoad`, `Perspective` : ce que chacun lit | Implémenté et testé |
| `Store\InMemoryWestMarchesStore` : le magasin des tests | Implémenté et testé |
| Le bundle, un paquet à part : un magasin Doctrine, le tableau, le formulaire du compte rendu et la carte à l'écran | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis et installation. |
| [Campagnes ouvertes](doc/fr/west-marches.md) | Le groupe de meneurs, le tableau, les groupes, la liste d'attente, les comptes rendus, les récompenses, le registre, la carte et les corrections. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/west-marches
```

```php
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\Perspective;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\WestMarches;

$marches = new WestMarches($store);

$marches->addGameMaster('marches-1', 'member-ana');
$marches->addRegion(new Region('old-hills', 'marches-1', 'The old hills', 'Barrows and heather.', 'The dead walk here.'));
$marches->addCharacter(new Character('brienne', 'marches-1', 'member-ben', 'Brienne'));
$marches->propose(new Outing('barrow', 'marches-1', 'member-ben', 'Clear the barrow', $now, maxPlayers: 5));

$marches->signUp('barrow', 'brienne', $now);
$marches->take('barrow', 'member-ana', $saturday);
$marches->report(new OutingReport('barrow', 'member-ana', $saturday, 'The barrow is clear.', [new CharacterOutcome('brienne', gold: 40)], ['old-hills']));

$map = $marches->map('marches-1', Perspective::Players);
```

## Prérequis

PHP 8.5 ou plus récent.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md)
et le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la [politique de
sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
