<!-- phil-dev source-sha256=23bdabdfdb5f476fe58c5693178cf286c9958e6f02c1b4c95a65a27de81e7397 -->
# tilttek/soundboard

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/soundboard/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/soundboard)

**Ambiances et effets sonores pour une séance : une boucle de fond avec des sons tirés au hasard par-dessus, et des
sons courts joués par qui en a le droit.**

tilttek/soundboard est une bibliothèque PHP pour le meneur qui installe l'atmosphère d'une table. Une scène a son
ambiance : une boucle qui ne s'arrête jamais, le vent dans les arbres, et des sons posés par-dessus, un corbeau, une
branche qui craque, chacun rejoué après un intervalle tiré au hasard pour que la forêt ne sonne jamais deux fois
pareil. Une planche garde les sons courts de la séance, une porte qui claque, un dragon qui rugit, chacun borné en
durée et en taille, et les joue pour le meneur et les joueurs qu'elle laisse faire. Un auditeur règle ses propres
volumes, par canal, sans toucher à ceux des autres.

La bibliothèque décide de ce qui joue, quand et à quel volume ; elle garde la référence de l'application à chaque
fichier audio et ne lit jamais le fichier. Ranger, mesurer et servir l'audio revient à l'application, ou à
`phil/audio`.

- **Des ambiances en couches** : une boucle et jusqu'à 20 couches, chacune rejouée après un intervalle tiré entre
  deux bornes, de 1 à 3 600 secondes ; un plan des repères sur un tronçon d'au plus un jour, rejoué par un générateur
  aléatoire à graine.
- **Des sons courts bornés** : 5,2 secondes et 512 Kio par défaut, comme la planche de sons de Discord, un volume et
  un émoji ; 100 sons par planche.
- **Joués par qui en a le droit** : le meneur toujours, puis tous les joueurs ou seulement ceux nommés.
- **Des listes de lecture** : séquentielles, mélangées, simultanées ou lancées à la demande, comme celles de
  Foundry VTT, avec des fondus d'au plus 30 secondes ; jusqu'à 200 pistes.
- **Des noms masqués** : un son ou une piste que les joueurs entendent sans voir ce que c'est.
- **Des volumes par auditeur** : un volume général et un par canal — musique, ambiance, effets — en pour cent
  entiers, jamais plus fort que l'enregistrement.
- **Sûr en worker** : des valeurs immuables, un planificateur qui ne garde que son générateur aléatoire.

## État

| Partie | État |
|---|---|
| `Effect`, `EffectLimits`, `Board`, `PlayPolicy` : les sons courts et qui les joue | Implémenté et testé |
| `Ambience`, `LoopSpan`, `Layer`, `AmbienceScheduler`, `Cue` : les ambiances en couches | Implémenté et testé |
| `Playlist`, `Track`, `PlaybackMode`, `Crossfade`, `Loudness` : les listes de lecture | Implémenté et testé |
| `Mixer`, `Channel`, `Volume` : les volumes d'un auditeur | Implémenté et testé |
| Le lecteur du navigateur et la télécommande du meneur | Dans `tilttek/soundboard-bundle` |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Sons](doc/fr/sounds.md) | La planche, les ambiances, les listes de lecture et les volumes. |
| [Exceptions](doc/fr/exceptions.md) | Ce que la bibliothèque lève, et quand. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Tests](doc/fr/testing.md) | Les tests du paquet. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/soundboard
```

```php
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\AmbienceScheduler;
use Tilttek\Soundboard\Board;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\PlayPolicy;

$board = new Board(new PlayPolicy('game-master', ['ana']))
    ->with(new Effect('roar', 'Dragon roars', 'sounds/roar.ogg', 3_100, 210_000, emoji: '🐉'));
$effect = $board->play('roar', 'ana'); // PlayRefused for a player the board does not let in

$forest = new Ambience('Forest', 'loops/forest.ogg', [new Layer('sounds/crow.ogg', 20, 90)]);
foreach (new AmbienceScheduler()->plan($forest, 0, 600) as $cue) {
    // start $cue->layer->source at $cue->second
}
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
