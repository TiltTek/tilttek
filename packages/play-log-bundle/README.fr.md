<!-- phil-dev source-sha256=fd935e2042c6cc38a1ab798c4122d5f49f7a826a57845b1e67a7569c32965f4c -->
# Tilttek Play Log Bundle

[English](README.md)

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/play-log-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/play-log-bundle)

**Un carnet de parties dans une application Symfony : les membres notent leurs parties avec scores et gagnants,
confirment les places qu'on leur donne, et lisent leurs statistiques et celles de leurs groupes.**

tilttek/play-log-bundle apporte `tilttek/play-log` à une application Symfony. La bibliothèque porte les règles — les
places, les confirmations, les refus, les statistiques — et `tilttek/game-catalog` les jeux ; le bundle ajoute les
tables, les pages, les droits et les demandes sur les données personnelles. Une application sans Symfony utilise la
bibliothèque seule.

- **Ce qui a été joué.** Le jeu, ses joueurs, leurs scores, qui a gagné, et, quand on les connaît, la date, la durée, le
  groupe et le lieu. Une partie sans date reste sans date.
- **Personne n'est nommé sans avoir son mot à dire.** Un membre à qui on donne une place la confirme d'abord. D'ici là,
  lui et le membre qui a noté la partie sont seuls à y lire son nom ; une place refusée devient celle d'un invité, et
  le reste tant que le refus n'est pas levé.
- **Des statistiques jamais gardées.** Parties, victoires, temps de jeu, meilleurs scores, partenaires et indice h,
  calculés à chaque lecture, pour un membre ou pour un groupe.
- **Vos fichiers.** Les parties s'emportent en CSV ou en JSON.
- **Écrit une seule fois.** Un formulaire envoyé deux fois note une seule partie, et deux corrections simultanées ne se
  mélangent jamais.
- **Fonctionne sans JavaScript**, en anglais et en français.

## État

| Partie | État |
|---|---|
| Les parties, leurs places et les refus, sur Doctrine | Fait et testé |
| Les pages : noter, corriger, confirmer, refuser | Fait et testé |
| Les statistiques d'un membre et d'un groupe, et les fichiers | Fait et testé |
| L'exportation et l'effacement par `phil/privacy-bundle` | Fait et testé |

L'importation des parties gardées par une autre application n'y est pas : elle revient à `tilttek/play-log`.

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation, les routes et les paquets facultatifs. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Écrans](doc/fr/screens.md) | Chaque page, qui l'ouvre et ce qu'elle refuse. |
| [Base de données](doc/fr/database.md) | Les trois tables, les migrations et les écritures simultanées. |
| [Vie privée](doc/fr/privacy.md) | Ce qui est gardé d'un membre, qui le lit, son exportation et son effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Les ports, les services, les événements et les gabarits. |
| [Tests](doc/fr/testing.md) | Comment une application teste ses propres services avec le bundle. |
| [Référence](doc/fr/reference.md) | Les classes, les routes et la fonction Twig. |

## Démarrage rapide

```php
// config/bundles.php
Tilttek\PlayLogBundle\TilttekPlayLogBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_play_log.yaml
tilttek_play_log:
    catalog_store: App\Game\DoctrineCatalogStore
    player_access: App\Play\PlayAccess
    player_directory: App\Play\Players
```

```yaml
# config/routes/tilttek_play_log.yaml
tilttek_play_log:
    resource: '@TilttekPlayLogBundle/config/routes.php'
    prefix: /plays
```

Toutes les pages sont refusées tant que `player_access` ne nomme pas un service : les
[points d'extension](doc/fr/extension-points.md) en montrent un.

## Prérequis

PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8 ou une version
plus récente. L'application garde les jeux de `tilttek/game-catalog` dans son propre stockage.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md)
et le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la [politique de
sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
