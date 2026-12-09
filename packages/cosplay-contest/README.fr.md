<!-- phil-dev source-sha256=c47ef969252292e94099895084aaa43f0e4be754836347eee7cec3abf772ac1e -->
# tilttek/cosplay-contest

**Un concours de costumes : divisions, inscriptions et liste d'attente, ordre de passage tiré d'une graine, notes du
jury, vote du public par badge, et les prix.**

tilttek/cosplay-contest est une bibliothèque PHP simple pour le concours de costumes d'un salon. Les organisateurs
déclarent les divisions — débutant, intermédiaire, maître, enfants, groupes — et la fenêtre où les inscriptions sont
ouvertes ; les participants inscrivent un costume solo ou de groupe, avec le personnage, l'œuvre d'où il vient, la
musique qu'ils déposent et ce qu'ils permettent de leurs photos. Une division pleine met les inscriptions suivantes en
liste d'attente ; un retrait donne la place à la première qui attend. L'ordre de passage est tiré d'une graine que
chacun peut tirer de nouveau ; le jury note sur phil/proposal-review, le public vote sur phil/poll, et les prix
viennent des deux.

- **Des divisions et leurs limites** : une capacité, un temps de scène, l'ordre où elles passent ; une personne dans
  autant d'inscriptions que le concours le permet.
- **Des inscriptions avec liste d'attente** : inscrites ou en attente, premier arrivé premier servi ; un retrait fait
  monter la suivante.
- **Des photos avec accord** : aucune, au sein du concours, ou publiées ; les photos d'un mineur seulement avec
  l'accord d'un tuteur.
- **Un ordre de passage que chacun peut vérifier** : tiré d'une graine, chaque division d'un seul bloc, avec le
  changement de scène et les pauses ; une inscription déplacée dans sa division, ou retirée quand elle ne se présente
  pas.
- **Un jury qui ne note jamais sa propre inscription** : une campagne de phil/proposal-review par division, les
  porteurs comme auteurs, une grille de confection, de fidélité et de présentation.
- **Un vote par badge** : le premier vote d'un badge compte, un participant ne vote jamais pour sa propre inscription ;
  compté par phil/poll.
- **Des prix** : meilleur du concours, gagnant et second de chaque division, prix du public ; égalités partagées.
- **Des formes stockées vérifiées** : versionnées, chaque clé vérifiée, la place de chaque refus nommée ; passées au
  fuzz.
- **Sûr en worker** : valeurs immuables, services sans état.

## État

| Partie | État |
|---|---|
| `Contest`, `Division` : le concours et ses divisions | Implémenté et testé |
| `Entry`, `PhotoConsent` : une inscription et ses photos | Implémenté et testé |
| `Registrations`, `Status` : les inscriptions et la liste d'attente | Implémenté et testé |
| `RunningOrder`, `Slot` : l'ordre de passage | Implémenté et testé |
| `Jury` : les campagnes de phil/proposal-review | Implémenté et testé |
| `PublicVote`, `Vote`, `PublicVoteResult` : le vote du public | Implémenté et testé |
| `Awards`, `Award`, `AwardKind` : les prix | Implémenté et testé |
| `ContestCodec` : les formes stockées | Implémenté et testé, passé au fuzz |
| Le bundle : magasin, formulaires d'inscription, écrans du jury, vote par code QR | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis et installation. |
| [Inscriptions](doc/fr/registrations.md) | Le concours, ses divisions, les inscriptions, la liste d'attente et les photos. |
| [L'ordre de passage](doc/fr/running-order.md) | Le tirage par graine, les passages, déplacer et retirer une inscription. |
| [Le jury](doc/fr/jury.md) | Les campagnes de phil/proposal-review, la grille et la politique. |
| [Le vote du public](doc/fr/public-vote.md) | Le bulletin, un vote par badge, et le décompte. |
| [Les prix](doc/fr/awards.md) | Comment les prix se décident à partir des notes et des votes. |
| [Les formes stockées](doc/fr/storage.md) | Les valeurs simples où se gardent les inscriptions et un ordre de passage. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzz et le banc. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/cosplay-contest
```

```php
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;

$contest = new Contest('spring', 'Spring masquerade', [
    new Division('beginner', 'Beginner', capacity: 20),
    new Division('master', 'Master', maxStageSeconds: 180),
], $opens, $closes);

$registrations = Registrations::of($contest)->register(
    Entry::of('e-17', 'beginner', ['u-201'], 'Aloy', 'Horizon Zero Dawn')
        ->withStageSeconds(90)
        ->withMusic('upload-88')
        ->withPhotos(PhotoConsent::Public),
    $now,
);

$order = RunningOrder::draw($registrations, 'spring-2027', breakSeconds: 300);
$vote = PublicVote::onStage($order);
$count = $vote->count($votes);                 // the Vote values the application kept
$awards = Awards::decide($registrations, $standings, $count);
```

## Prérequis

PHP 8.5 ou une version plus récente avec `ext-mbstring`, phil/poll et phil/proposal-review.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
