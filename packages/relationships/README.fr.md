<!-- phil-dev source-sha256=ef2a43b22f83929fd8226221834ef5b0dc90139eae29a3076b72d70cec770204 -->
# tilttek/relationships

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/relationships/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/relationships)

**Les liens entre personnages et personnages non joueurs, et leur évolution.**

tilttek/relationships est une bibliothèque PHP. Elle garde les liens entre les personnages et les personnages non
joueurs (PNJ) d'une campagne : qui ressent quoi envers qui, depuis quand, et chaque changement depuis. Elle dessine en
graphe les liens autour d'un personnage, ou de toute la campagne, et ne montre à chaque lecteur que ce que son
personnage sait, lu dans tilttek/player-knowledge.

- **Orienté ou réciproque, dit explicitement** : un lien est ressenti par un bout envers l'autre, ou partagé par les
  deux ; deux personnages ont un lien réciproque, ou un lien orienté dans chaque sens, si bien que ce que chacun
  ressent envers l'autre n'est jamais ambigu.
- **Une attitude qui évolue** : une étiquette que la campagne choisit — ami, rival, en dette — et un degré de -3 à +3 ;
  chaque changement garde sa date, qui l'a noté, sa séance et pourquoi ; l'attitude à tout moment se relit.
- **Ce qu'un PNJ ressent** : `attitude()` dit ce qu'un personnage ressent envers un autre, maintenant ou à un moment,
  pour qu'un PNJ accueille quelqu'un comme il se doit.
- **Un explorateur en graphe** : les personnages à un, deux ou trois liens d'un personnage, les plus proches d'abord,
  et les liens entre eux, tels qu'ils sont ou tels qu'ils étaient à un moment ; les éléments d'un graphe Cytoscape.js,
  prêts à dessiner.
- **Toute la campagne d'un coup** : chaque lien que le lecteur peut voir, sans personnage de départ ; au-delà de la
  limite, les personnages qui ont le plus de liens restent.
- **Visible au niveau le plus restreint de ses deux bouts** : un personnage caché derrière des secrets ne se montre à
  un lecteur qu'une fois qu'il les connaît tous ; un lien ne se montre que si le lecteur voit ses deux bouts et connaît
  les secrets du lien lui-même. Un personnage caché ne se montre jamais, pas même comme un trou qu'un chemin contourne.
- **Retiré sans casser une page** : retirer un personnage met fin à chacun de ses liens, et les rend ; aucun lien ne
  reste avec un bout manquant.
- **Borné et vérifié** : identifiants communs avec tilttek/player-knowledge, seize secrets par personnage ou par lien,
  500 changements par lien, 2 000 personnages par campagne, 200 dans le graphe autour d'un personnage ; les
  graphes sont passés au fuzz.
- **Deux écritures à la fois ne perdent rien** : un magasin refuse un changement qui ne suit pas l'historique gardé, un
  lien dont la place a été prise ou dont un bout a été retiré entre-temps, et un personnage ou les secrets d'un lien
  enregistrés d'une page lue avant qu'un autre meneur les change ; un renommage n'efface jamais un secret ajouté
  entre-temps.

## État

| Partie | État |
|---|---|
| `Party`, `Attitude`, `Change`, `Relationship` : les personnages, les liens et leur historique | Implémenté et testé |
| `Relationships` : ajouter, lier, changer, cacher, délier, retirer, l'attitude d'un personnage envers un autre | Implémenté et testé |
| `Visibility` : ce qu'un lecteur voit, lu dans tilttek/player-knowledge | Implémenté et testé |
| `Relationships::explore()` et `exploreCampaign()`, `Graph`, `Edge` : le graphe autour d'un personnage ou d'une campagne, et ses éléments Cytoscape.js | Implémenté et testé |
| `Store\InMemoryRelationshipStore` : le magasin des tests | Implémenté et testé |
| Le bundle, un paquet à part : un magasin Doctrine, le contrôleur Stimulus qui dessine le graphe, la page d'un personnage | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Relations](doc/fr/relationships.md) | Personnages, liens, attitudes et leur historique, visibilité et graphe. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/relationships
```

```php
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\Perspective;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;

$relationships = new Relationships(new InMemoryRelationshipStore()); // your own stores in an application
$knowledge = new Knowledge(new InMemoryKnowledgeStore());
$now = new DateTimeImmutable('2026-12-10 20:00 UTC');
$later = new DateTimeImmutable('2026-12-17 21:30 UTC');

$knowledge->record('spy-unmasked', 'campaign-7', 'The stranger is a spy');
$relationships->addParty(Party::character('wren', 'campaign-7', 'Wren'));
$relationships->addParty(Party::npc('spy', 'campaign-7', 'The stranger', secrets: ['spy-unmasked']));

$relationships->link('wren-spy', 'wren', 'spy', Direction::OneWay, new Change(new Attitude('friend', 2), $now, 'member-gm'));
$relationships->change('wren-spy', new Change(new Attitude('betrayed', -3), $later, 'member-gm', 'session-9', 'The letter.'));

$graph = $relationships->explore('wren', $knowledge->snapshot('campaign-7', Perspective::inCharacter('wren')), depth: 2);
$elements = json_encode($graph); // nodes and edges for Cytoscape.js; the spy only once unmasked

$campaign = $relationships->exploreCampaign($knowledge->snapshot('campaign-7', Perspective::inCharacter('wren'))); // every link Wren may see
```

## Prérequis

PHP 8.5 ou une version plus récente, et tilttek/player-knowledge.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md)
et le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
