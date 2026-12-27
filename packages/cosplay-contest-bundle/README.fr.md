<!-- phil-dev source-sha256=ba5c734a7e354a61650637995c645a63510f7ea3ce59e6b0f2073cead140f9fb -->
# Tilttek Cosplay Contest Bundle

[English](README.md)

**Des concours de costumes dans une application Symfony : inscriptions et liste d'attente, jury, ordre de passage,
vote du public par badge et prix.**

tilttek/cosplay-contest-bundle apporte `tilttek/cosplay-contest` à une application Symfony. La librairie tient les
règles : les divisions, la liste d'attente, le tirage, la grille du jury, le décompte et les prix. Le bundle ajoute les
tables, les pages, les droits et les demandes sur les données personnelles. Une application sans Symfony emploie la
librairie seule.

- **Jamais trop d'inscriptions.** Celles qui arrivent à la même seconde s'attendent ; une division pleine fait une liste
  d'attente, et un retrait donne la place à la première qui attend.
- **Un ordre de passage vérifiable.** Tiré d'une graine, ajusté à la main, puis publié avec ses heures.
- **Un jury indépendant.** Les juges sont nommés par division, ne notent jamais leur propre inscription et ne voient
  jamais les notes des autres.
- **Un vote par badge.** Le code QR d'un badge ouvre le vote ; la table ne dit jamais qui a voté pour qui.
- **Des photos avec accord.** Chaque inscription dit ce qui peut être montré. Pour une personne mineure, un tuteur
  accepte et l'équipe le confirme avant toute photo ; seule l'équipe lit ces accords.
- **Sans JavaScript**, en français et en anglais ; seule la célébration des prix en emploie.

## État

| Partie | État |
|---|---|
| Les concours et leurs inscriptions, sur Doctrine | Fait et testé |
| Les pages des participants, des juges et de l'équipe | Fait et testé |
| Le vote du public et les prix | Fait et testé |
| L'exportation et l'effacement par `phil/privacy-bundle` | Fait et testé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Les exigences, l'installation, les routes et les paquets facultatifs. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Pages](doc/fr/pages.md) | Chaque page, qui l'ouvre et ce qu'elle refuse. |
| [Base de données](doc/fr/database.md) | Les tables, les migrations et les écritures simultanées. |
| [Vie privée](doc/fr/privacy.md) | Ce qui est gardé d'un membre, son exportation et son effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Les ports, les services et les événements. |
| [Tests](doc/fr/testing.md) | Comment une application teste ses propres services avec le bundle. |

## Démarrage rapide

```php
// config/bundles.php
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\CosplayContestBundle\TilttekCosplayContestBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_cosplay_contest.yaml
tilttek_cosplay_contest:
    contest_access: App\Contest\Access
    contestant_directory: App\Contest\Members
    badge_reader: App\Contest\Badges
```

```yaml
# config/routes/tilttek_cosplay_contest.yaml
tilttek_cosplay_contest:
    resource: '@TilttekCosplayContestBundle/config/routes.php'
    prefix: /costume-contests
```

Les pages emploient trois recettes de `phil/ux-kit-bundle` : l'[installation](doc/fr/installation.md) dit comment les
ajouter.

Sans `contest_access`, tout le monde est un visiteur : les [points d'extension](doc/fr/extension-points.md) en montrent
un.

## Exigences

PHP 8.5 ou plus, Symfony 8.2 ou plus, et l'ORM de Doctrine 3.8 ou plus.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
