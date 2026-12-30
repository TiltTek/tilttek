<!-- phil-dev source-sha256=c34e5a783b15ca1c6e6a5074f4ec76c1cdde4c713593976a595772a20801b9c0 -->
# Tilttek Game Night Bundle

[English](README.md)

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/game-night-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/game-night-bundle)

**Des soirées de jeux dans une application Symfony : les membres s'inscrivent avec un invité, attendent une place,
choisissent une table et votent pour les jeux que leurs animateurs prévoient.**

tilttek/game-night-bundle apporte `tilttek/game-night` à l'application Symfony d'un club ou d'une boutique. La
bibliothèque porte les règles — les places, la liste d'attente, le vote, le choix d'un jeu — et `tilttek/game-catalog`
les jeux ; le bundle ajoute les tables, les pages, les droits et les demandes sur les données personnelles. Une
application sans Symfony utilise la bibliothèque seule.

- **Une place, seul ou avec un invité.** Une inscription a ses places quand elles sont libres, et attend son tour sinon.
  Une place libérée va à la première personne en attente, et un événement le dit.
- **Deux inscriptions en même temps.** Chacune a sa réponse : un changement fait pendant que la soirée change est refait
  sur ce qu'elle est devenue, après une courte pause tirée au hasard.
- **Des tables et des jeux.** Un animateur prévoit les tables, leur jeu et qui les mène ; les membres s'assoient où il
  reste de la place.
- **Un jeu qui convient.** Des suggestions pour les joueurs et le temps qu'il y a, parmi les jeux du club et ceux que
  les membres peuvent apporter, avec le nombre de votes sur lequel chaque avis repose.
- **Une salle qui ferme à l'heure.** Un animateur peut dire que la fin ne bouge pas, et garder des minutes pour préparer
  et ranger : les jeux qui finissent à temps viennent d'abord, et ceux de durée inconnue sont listés à part.
- **Un vote que personne ne lit.** Les pages montrent ce que chaque jeu a reçu, jamais qui a voté pour lui.
- **Des noms pour ceux qui viennent.** Seuls les membres qui ont une place, et les animateurs, lisent qui d'autre vient.
- **La prochaine soirée en un formulaire.** Une semaine plus tard, avec les mêmes tables.
- **Fonctionne sans JavaScript**, en anglais et en français.

## État

| Partie | État |
|---|---|
| Les soirées, leurs tables, leurs inscriptions et leurs votes, sur Doctrine | Fait et testé |
| Les pages d'un membre : s'inscrire, s'asseoir, voter | Fait et testé |
| Les pages d'un animateur : prévoir, publier, tables, annuler | Fait et testé |
| Les suggestions, et les parties envoyées à un carnet | Fait et testé |
| L'exportation et l'effacement par `phil/privacy-bundle` | Fait et testé |

La date et le lieu d'une soirée ne changent plus une fois qu'elle est prévue : `tilttek/game-night` n'a pas ce
changement. Supprimez le brouillon, ou annulez la soirée et prévoyez-en une autre comme elle.

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation, les routes et les paquets facultatifs. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Écrans](doc/fr/screens.md) | Chaque page, qui l'ouvre et ce qu'elle refuse. |
| [Base de données](doc/fr/database.md) | Les quatre tables, les migrations et les écritures simultanées. |
| [Vie privée](doc/fr/privacy.md) | Ce qui est gardé d'un membre, qui le lit, son exportation et son effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Les ports, les services, les événements et les gabarits. |
| [Tests](doc/fr/testing.md) | Comment une application teste ses propres services avec le bundle. |
| [Référence](doc/fr/reference.md) | Les classes, les routes et la fonction Twig. |

## Démarrage rapide

```php
// config/bundles.php
Tilttek\GameNightBundle\TilttekGameNightBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    catalog_store: App\Game\DoctrineCatalogStore
    night_access: App\Night\Access
    member_directory: App\Night\Members
    venues:
        club: The club room
```

```yaml
# config/routes/tilttek_game_night.yaml
tilttek_game_night:
    resource: '@TilttekGameNightBundle/config/routes.php'
    prefix: /game-nights
```

Toutes les pages sont refusées tant que `night_access` ne nomme pas un service : les [points
d'extension](doc/fr/extension-points.md) en montrent un.

## Prérequis

PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8 ou une version
plus récente. L'application garde les jeux de `tilttek/game-catalog` dans son propre stockage.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md)
et le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la [politique de
sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
