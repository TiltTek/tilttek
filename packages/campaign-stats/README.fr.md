<!-- phil-dev source-sha256=2270aedd53038528eb6f5470890918caa2b70f14ff6f36d502498ae2d975396a -->
# tilttek/campaign-stats

**Statistiques de campagne.**

tilttek/campaign-stats est une bibliothèque PHP. Elle raconte une campagne en chiffres — les séances tenues et
annulées, les heures jouées, qui est venu et combien de fois, les niveaux et les étapes de l'histoire, les moments
marquants notés par le meneur, les dés de la table — calculés chaque fois qu'on les demande, à partir de ce que la
campagne enregistre déjà. Elle ne stocke rien d'elle-même : une source lit le journal des parties, le planificateur, la
progression et les dés là où ils sont gardés.

- **Lu, jamais stocké deux fois** : un seul port, `CampaignSource`, fournit les séances, les étapes et les lancers
  d'une campagne sur une période ; un adaptateur les lit là où l'application les garde déjà.
- **Séances et heures** : les séances tenues et annulées, les minutes jouées, la durée moyenne des séances dont la
  durée est connue, la première et la dernière ; une séance que la source donne deux fois compte une fois ; une durée
  inconnue reste inconnue plutôt que devinée.
- **Présence** : pour chaque joueur venu, les séances suivies sur les séances tenues, les plus assidus d'abord.
- **Étapes et bilan** : niveaux atteints, étapes de l'histoire et moments marquants du meneur, dans l'ordre où ils
  ont été atteints, pour bâtir le bilan de la campagne.
- **Les dés de la table, additionnés** : les lancers par sorte de dé, leur moyenne à côté de celle d'un dé équilibré,
  combien de fois chacun est tombé sur sa plus haute et sa plus basse face.
- **Bienveillant envers les joueurs** : la chance d'un joueur aux dés n'est montrée qu'à ce joueur, jamais à la
  table, et les dés de la table cachent un dé lancé surtout par un joueur ; aucun chiffre ne classe les morts des
  personnages.
- **Borné et vérifié** : au plus 10 000 éléments lus de chaque source pour un résultat, qui dit s'il y en avait
  davantage ; des entrées bornées ; passé au fuzz.
- **Sûr en worker** : des valeurs immuables, un service sans état.

## État

| Partie | État |
|---|---|
| `Session`, `Milestone`, `Roll`, `Period` : ce qu'une campagne enregistre, borné et vérifié | Implémenté et testé |
| `CampaignStatistics`, `CampaignSummary`, `Attendance` : le bilan d'une campagne, calculé à la demande | Implémenté et testé, passé au fuzz |
| `DiceSummary`, `DieTally` : les dés de la table, et la chance d'un joueur pour lui seul | Implémenté et testé |
| `Contract\CampaignSource`, `Store\InMemoryCampaignSource` : le port et la source des tests | Implémenté et testé |
| Les adaptateurs du journal des parties, du planificateur et de la progression, et les pages du bundle | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Statistiques](doc/fr/statistics.md) | Ce que contient un bilan, comment il lit la campagne, les dés et la chance des joueurs. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/campaign-stats
```

```php
use Tilttek\CampaignStats\CampaignStatistics;
use Tilttek\CampaignStats\MilestoneKind;

// $source implements Contract\CampaignSource over the play log, the scheduler and the progression.
$statistics = new CampaignStatistics($source);
$summary = $statistics->summary('campaign-12');

echo $summary->held, ' sessions, ', intdiv($summary->minutes, 60), " hours\n";

foreach ($summary->attendance as $attendance) {
    echo $attendance->player, ': ', $attendance->attended, ' of ', $attendance->held, "\n";
}

foreach ($summary->milestonesOf(MilestoneKind::Highlight) as $moment) {
    echo $moment->on->format('Y-m-d'), ' ', $moment->label, "\n";
}

$myLuck = $statistics->luckOf('campaign-12', viewer: $member, player: $member);
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
