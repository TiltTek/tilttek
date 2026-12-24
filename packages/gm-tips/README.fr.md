<!-- phil-dev source-sha256=d99ca645043b22f2729973e5d39fafab5608bf6655c5582c815d907f2209c962 -->
# tilttek/gm-tips

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/gm-tips/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/gm-tips)

**De courts conseils pour les meneurs de jeu, choisis selon la situation du moment, comme un joueur discret ou un combat
qui traîne, et écrits avec leurs sources citées.**

tilttek/gm-tips est une bibliothèque PHP. Le meneur dit ce à quoi il fait face — un joueur discret, un combat qui
traîne, des joueurs qui ont quitté la route prévue — et à quel moment de la séance : la préparation, l'ouverture, le
jeu, la clôture ou l'après. La bibliothèque choisit les conseils qui y répondent dans un recueil de courts conseils,
chacun étiqueté avec les situations auxquelles il répond et les moments où il convient. Elle fournit dix-sept conseils
en anglais et en français, écrits dans leurs propres mots, avec les œuvres dont ils s'inspirent citées ; une
application ajoute les siens, ou réécrit ceux qui sont fournis.

- **Étiquetés par situation** : un conseil répond à une ou plusieurs situations, nommées par de simples étiquettes ;
  treize sont fournies, et une application peut utiliser les siennes.
- **Par moment** : la préparation, l'ouverture, le jeu, la clôture, l'après ; un conseil peut convenir à tout moment.
- **La meilleure réponse d'abord** : les conseils qui répondent à plus de situations viennent d'abord ; entre égaux,
  l'ordre est tiré d'une graine, si bien que la même séance reçoit les mêmes conseils et qu'une autre en reçoit
  d'autres.
- **Pas deux fois** : les conseils déjà montrés sont écartés sur demande.
- **Sources citées, jamais reprises** : chaque conseil fourni est écrit dans ses propres mots ; les œuvres dont il
  s'inspire sont nommées, avec leurs liens.
- **À étendre** : ajouter des conseils, réécrire un conseil fourni en donnant son identifiant, fusionner des recueils,
  retirer des conseils.
- **Entrées bornées et vérifiées** : des slugs pour les identifiants et les étiquettes, des textes UTF-8 de longueur
  bornée, des liens web seulement ; passées au fuzz.
- **Sûr en worker** : des valeurs immuables, un conseiller sans état.

## État

| Partie | État |
|---|---|
| `Tip`, `Source`, `Tag`, `Moment` : un conseil, les œuvres dont il s'inspire, ses situations et ses moments | Implémenté et testé |
| `TipBook` : les conseils par identifiant, fusionnés, réécrits ou retirés | Implémenté et testé |
| `Situation`, `Advisor`, `Advice` : les conseils qui répondent à ce à quoi le meneur fait face | Implémenté et testé, passé au fuzz |
| `BuiltInTips` : dix-sept conseils en anglais et en français | Implémenté et testé |
| Le bundle : les conseils à côté du plan de séance, les conseils d'une communauté | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Situations et conseils](doc/fr/advice.md) | Les conseils, les étiquettes, les moments, les conseils fournis et la façon dont le conseiller choisit. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/gm-tips
```

```php
use Tilttek\GmTips\Advisor;
use Tilttek\GmTips\BuiltInTips;
use Tilttek\GmTips\Moment;
use Tilttek\GmTips\Situation;
use Tilttek\GmTips\Tag;

$advisor = new Advisor(BuiltInTips::forLocale('en'));

foreach ($advisor->advise(Situation::at(Moment::Play, Tag::DRAGGING_FIGHT, Tag::LOW_ENERGY), 2) as $advice) {
    echo $advice->tip->title, ': ', $advice->tip->advice, "\n";
}
// Change what the fight is about: Add a goal in the middle of the fight: ...
// (then one of the tips that answer one of the two situations)
```

`BuiltInTips::forLocale('fr_CA')` donne les mêmes conseils en français.

## Prérequis

PHP 8.5 ou une version plus récente, avec `ext-mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
