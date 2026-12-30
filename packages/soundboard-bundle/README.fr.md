<!-- phil-dev source-sha256=19833d85e928b555444771b48ec08265555cda68e4b3ab2e67cc4aba8fb9341b -->
# tilttek/soundboard-bundle

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/soundboard-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/soundboard-bundle)

**La planche sonore d'une table dans une application Symfony : un lecteur dans chaque navigateur, avec ses propres
volumes, et la télécommande du meneur de jeu, en direct par Mercure.**

tilttek/soundboard-bundle est un bundle Symfony construit sur `tilttek/soundboard`. Chaque auditeur d'une table ouvre
son lecteur, rejoint le son de la table d'un clic — les navigateurs ne jouent rien avant — et entend les signaux de la
télécommande : un son court, une ambiance dont les couches reviennent après un intervalle tiré au hasard, une liste de
lecture avec ses fondus, ou le silence. Les volumes sont ceux de l'auditeur, un général et un par canal, gardés par son
seul navigateur. Le meneur lance les ambiances et la musique depuis la télécommande ; les joueurs que la planche admet
y jouent aussi ses sons courts. Chaque pression est poussée sur un sujet Mercure privé de la table, auquel seuls les
auditeurs que l'application assoit s'abonnent ; un son caché leur parvient sans son nom.

## État

| Partie | État |
|---|---|
| Les planches de la configuration, ou le dépôt de l'application qui les garde | Implémenté et testé |
| `SoundboardRemote` : qui appuie sur quoi, le signal que pousse chaque pression, les noms cachés tenus loin des joueurs | Implémenté et testé |
| Le sujet privé de chaque table sur un hub Mercure et l'autorisation de ses auditeurs | Implémenté et testé |
| Les pages du lecteur et de la télécommande, leurs routes et le jeton CSRF sans état de la télécommande | Implémenté et testé |
| `soundboard_player()`, `soundboard_remote()`, dessinés avec le kit PHIL UX, en anglais et en français | Implémenté et testé |
| Les contrôleurs Stimulus du lecteur et de la télécommande | Implémentés et testés |
| Les fichiers audio eux-mêmes | Hors de ce paquet : `phil/audio` peut les garder et les mesurer ; le bundle ne s'y branche pas encore |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, enregistrement du bundle, routes, hub et recettes du kit. |
| [Configuration](doc/fr/configuration.md) | Chaque clé, sa valeur par défaut et ce qu'elle règle. |
| [Le lecteur et la télécommande](doc/fr/player-and-remote.md) | Les pages, les fonctions Twig, les signaux, les contrôleurs Stimulus et l'accessibilité. |
| [Points d'extension](doc/fr/extension-points.md) | Qui est assis à une table, d'où viennent les planches et les fichiers, gabarits et traductions. |
| [Tests](doc/fr/testing.md) | Les tests du bundle, et comment tester une application qui l'utilise. |
| [Référence](doc/fr/reference.md) | Chaque type et chaque service du bundle. |

## Démarrage rapide

```sh
composer require tilttek/soundboard-bundle symfony/mercure-bundle
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card button; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

```yaml
# config/packages/tilttek_soundboard.yaml
tilttek_soundboard:
    table_access: App\Table\TableMembers
    layout: base.html.twig   # a template of the application, which loads its JavaScript
    tables:
        'table:7':
            game_master: 'member:1'
            everyone: true
            effects:
                roar: { name: Dragon roars, source: roar.ogg, milliseconds: 3100, bytes: 210000, emoji: 🐉 }
            ambiences:
                forest: { name: Forest, loop: forest.ogg, layers: [{ source: crow.ogg, min_gap: 20, max_gap: 90 }] }

# config/routes/tilttek_soundboard.yaml
tilttek_soundboard:
    resource: '@TilttekSoundboardBundle/config/routes.php'
```

Le lecteur est alors à `/soundboard/table:7`, et la télécommande à `/soundboard/table:7/remote` ; une page de
l'application les dessine avec `{{ soundboard_player('table:7') }}` et `{{ soundboard_remote('table:7') }}`. Le lecteur
a besoin de son contrôleur Stimulus : voir [Installation](doc/fr/installation.md#les-contrôleurs-stimulus).

## Prérequis

PHP 8.5 ou plus récent, Symfony 8.2.2, `tilttek/soundboard`, `phil/ddd-bundle`, un hub Mercure pour les signaux en
direct, et les recettes Card et Button du kit PHIL UX avec Symfony UX pour les pages.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
