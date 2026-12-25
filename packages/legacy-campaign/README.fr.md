<!-- phil-dev source-sha256=25baf88a049d5f81e7a5a9e2b60c573ef319c5f6ef97c21b74591ca40a001826 -->
# tilttek/legacy-campaign

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/legacy-campaign/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/legacy-campaign)

**Les campagnes à héritage et leurs changements permanents.**

tilttek/legacy-campaign est une bibliothèque PHP. Elle garde ce qu'une campagne à héritage change pour de bon : les
éléments que la table débloque, détruit et marque, les enveloppes scellées qui s'ouvrent quand l'histoire les mérite,
et le journal de chaque changement permanent, que rien ne défait.

- **Des éléments dans leur boîte ou en jeu** : une ville, une classe, une règle, un objet ; chacun commence verrouillé
  ou débloqué, et un élément détruit ne revient jamais.
- **Des autocollants qui ne se décollent pas** : une cicatrice, une fortification, une malédiction, posée sur un
  élément en jeu et gardée même une fois l'élément détruit.
- **Des enveloppes scellées** : ce que les joueurs lisent dessus, une condition — « quand la ville tombe », « quand la
  crypte est trouvée et le roi balafré » —, et ce qu'elle contient : un texte et les éléments qu'elle débloque. Une
  enveloppe s'ouvre au premier changement après lequel sa condition est remplie, et chaque ouverture peut en ouvrir
  une autre ; une enveloppe manuelle attend le meneur.
- **Un calendrier de semaines** : la table commence une semaine à la fois, et une enveloppe peut attendre une semaine
  donnée — « à la semaine 12 », ou « à la semaine 12, une fois la crypte trouvée », avec les autres conditions.
- **Un journal jamais réécrit** : chaque changement numéroté et daté, avec qui l'a noté, sa séance, sa note et le
  changement dont il découle ; une erreur se corrige par un autre changement, jamais par un effacement, et une étape
  oubliée se rattrape avec la séance où elle aurait dû arriver.
- **Une feuille qui se lit d'un coup** : ce qui est débloqué, ce qui est détruit, ce que porte chaque élément, quelles
  enveloppes sont ouvertes ; les joueurs ne voient que ce que la table a vu, et le dessus des enveloppes encore
  scellées.
- **Un export qui revient** : la feuille et le journal d'une perspective, prêts pour `json_encode()` ; celui du meneur
  est une copie entière, rejouée sous les règles du jeu avant d'être restaurée.
- **Bornée et vérifiée** : 1 000 éléments, 200 enveloppes et 10 000 changements par campagne, 32 autocollants par
  élément ; des conditions à trois niveaux de combinaison ; passée au fuzz.

## État

| Partie | État |
|---|---|
| `Element`, `Sticker`, `Occasion`, `Condition`, `Envelope`, `PermanentChange` : les valeurs | Écrit et testé |
| `LegacyCampaign` : ajouter, débloquer, détruire, marquer, ouvrir, commencer une semaine, et les enveloppes qui suivent | Écrit et testé |
| `CampaignState` : la campagne rejouée depuis son journal | Écrit et testé |
| `Sheet`, `SheetElement`, `EnvelopeView`, `export()` : la campagne telle qu'une perspective la voit | Écrit et testé |
| `CampaignExport`, `restore()` : une campagne ramenée de son export | Écrit et testé |
| `Store\InMemoryLegacyCampaignStore` : le magasin des tests | Écrit et testé |
| Le bundle, un paquet à part : un magasin Doctrine, la page de la feuille, l'ouverture d'une enveloppe à l'écran | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Campagnes à héritage](doc/fr/legacy-campaign.md) | Éléments, autocollants, enveloppes et leurs conditions, le calendrier, le journal, la feuille, l'export et son retour. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et les cibles de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/legacy-campaign
```

```php
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\Perspective;

$campaign = new LegacyCampaign($store);

$campaign->addElement(new Element('port-alder', 'campaign-7', 'city', 'Port Alder', unlockedFromStart: true));
$campaign->addElement(new Element('old-tomb', 'campaign-7', 'place', 'The old tomb'));
$campaign->addEnvelope(new Envelope('fall', 'campaign-7', 'Open when the city falls', Condition::destroyed('port-alder'), 'Ash covers the bay.', ['old-tomb']));

$changes = $campaign->destroy('port-alder', new Occasion($now, 'member-gm', 'session-9', 'The siege.'));
// the city destroyed, the envelope opened, the tomb unlocked: three lines of the journal

$sheet = $campaign->sheet('campaign-7', Perspective::Players);
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md)
et le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la [politique de
sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
