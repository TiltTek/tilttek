<!-- phil-dev source-sha256=a0a379d90c393ea4cdca4a947a775726dad3009287c646744514ea3dad2d7988 -->
# Tilttek Game Shelf Bundle

[English](README.md)

**Des ludothèques dans une application Symfony : les membres listent les jeux qu'ils possèdent, échangent et souhaitent,
importent leur collection et choisissent qui la voit.**

tilttek/game-shelf-bundle apporte `tilttek/game-shelf` à une application Symfony. La bibliothèque porte les règles — les
exemplaires et leurs statuts, les souhaits et leur ordre, les notes, l'importation — et `tilttek/game-catalog` les
jeux ; le bundle ajoute les tables, les pages, les droits et les demandes sur les données personnelles. Une application
sans Symfony utilise la bibliothèque seule.

- **Une ligne par boîte.** Deux éditions d'un jeu sont deux exemplaires : l'un gardé, l'autre à échanger.
- **Une liste de souhaits dans l'ordre du membre**, par niveau d'abord, qui se monte et se descend avec deux boutons.
- **Privé tant que le membre n'en décide pas autrement.** La ludothèque et la liste de souhaits se montrent chacune à
  personne, aux membres connectés ou à tout le monde. L'endroit où une boîte est rangée et les notes ne sont jamais
  montrés.
- **Les soirées de jeux à part.** Montrer ses jeux à une soirée est un choix distinct : une ludothèque privée peut y
  servir, et une publique peut en rester absente.
- **Une collection apportée en un fichier**, exporté de BoardGameGeek ou de RPGGeek. Un fichier lu en partie ne marque
  jamais un jeu comme donné.
- **Ce qu'un membre garde, il peut l'emporter** : ses exemplaires, ses souhaits et ses notes en CSV.
- **Fonctionne sans JavaScript**, en anglais et en français.

## État

| Partie | État |
|---|---|
| Les ludothèques, leurs exemplaires, leurs souhaits et leurs notes, sur Doctrine | Fait et testé |
| Les pages d'un membre : exemplaires, souhaits, notes, partage | Fait et testé |
| L'importation d'un fichier de collection et les fichiers CSV | Fait et testé |
| La ludothèque d'un autre membre | Fait et testé |
| Les jeux donnés à `tilttek/game-night` | Fait et testé |
| L'exportation et l'effacement par `phil/privacy-bundle` | Fait et testé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation, les routes et les paquets facultatifs. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Écrans](doc/fr/screens.md) | Chaque page, qui l'ouvre et ce qu'elle refuse. |
| [Importation et exportation](doc/fr/import-export.md) | Le fichier de collection, sa synchronisation et les fichiers CSV. |
| [Base de données](doc/fr/database.md) | Les quatre tables, les migrations et les écritures simultanées. |
| [Vie privée](doc/fr/privacy.md) | Ce qui est gardé d'un membre, qui le lit, son exportation et son effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Les ports, les services, les événements, les soirées de jeux et les gabarits. |
| [Tests](doc/fr/testing.md) | Comment une application teste ses propres services avec le bundle. |
| [Référence](doc/fr/reference.md) | Les classes et les routes. |

## Démarrage rapide

```php
// config/bundles.php
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\GameShelfBundle\TilttekGameShelfBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_game_shelf.yaml
tilttek_game_shelf:
    catalog_store: App\Game\DoctrineCatalogStore
    shelf_access: App\Shelf\Access
    member_directory: App\Shelf\Members
```

```yaml
# config/routes/tilttek_game_shelf.yaml
tilttek_game_shelf:
    resource: '@TilttekGameShelfBundle/config/routes.php'
    prefix: /game-shelf
```

Toutes les pages sont refusées tant que `shelf_access` ne nomme pas un service : les
[points d'extension](doc/fr/extension-points.md) en montrent un.

## Prérequis

PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8 ou une version
plus récente. L'application garde les jeux de `tilttek/game-catalog` dans son propre stockage.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
