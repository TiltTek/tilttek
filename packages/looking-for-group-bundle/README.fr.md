<!-- phil-dev source-sha256=08ea11d3e7bd1978b5bb544079e64b585d4863474b3eb08b80138370f3ec3340 -->
# tilttek/looking-for-group-bundle

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/looking-for-group-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/looking-for-group-bundle)

**Recherche de groupe dans une application Symfony : annonces et recherches de tables sur matchmaking-bundle, avec leurs détails et les messages de candidature gardés dans des tables Doctrine DBAL.**

tilttek/looking-for-group-bundle apporte `tilttek/looking-for-group` à une application Symfony comme un usage de
`phil/matchmaking-bundle` : un meneur annonce une table avec des places libres, des joueurs annoncent qu'ils en
cherchent une, et chacun trouve l'autre par système de jeu, langue, lieu et semaine. La bibliothèque seule porte les
valeurs, pour une application sans Symfony.

- **Annoncer et chercher.** `LookingForGroup` garde ensemble les critères d'une annonce et ses détails, refuse un
  système que l'application ne connaît pas, et classe les annonces trouvées par minutes de la semaine partagées, en
  lisant d'un coup les détails de toutes.
- **Tables et campagnes.** Outils de sécurité recommandés ou exigés par le site, premiers pas d'une personne nouvelle
  et demande inversée, gabarits de table, annuaire de campagnes et candidatures avec un message.
- **Doctrine DBAL.** Le magasin « doctrine » garde les détails, les messages et qui les a écrits dans trois tables
  ajoutées au schéma des migrations, les clés comparées octet par octet ; une annonce et ses détails sont écrits dans une
  même transaction.
- **Vie privée.** Un message part quand sa candidature est terminée, ou après une durée de conservation ; avec
  `phil/privacy-bundle`, ce qu'un membre a écrit est exporté et effacé.
- **Le jumelage dessous.** Répondre, accepter, les mises en contact par consentement mutuel, les mineurs seulement avec
  un tuteur, les blocages et l'expiration sont ceux de `phil/matchmaking-bundle`, inchangés.

## État

| Partie | État |
|---|---|
| `TilttekLookingForGroupBundle` et sa configuration `tilttek_looking_for_group` | Implémenté et testé |
| `Application\LookingForGroup`, `Domain\TableSearch`, `Domain\TableMatches`, `Domain\TableMatch` et `Domain\OnboardingAnswers` | Implémenté et testé |
| Le magasin « doctrine » : `DbalTableDetails`, `DbalApplicationMessages`, `DbalRecordLedger`, `DbalUnitOfWork`, `LookingForGroupTables` et l'écouteur du schéma | Implémenté et testé |
| Une cible de fuzz sur ce qu'un formulaire de recherche remet au bundle, et des bancs d'essai d'une recherche et d'une purge | Implémenté et testé |
| `Application\PostRecords`, la commande de purge, et l'export et l'effacement par `phil/privacy-bundle` | Implémenté et testé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et les services que donne l'application. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Chercher une table](doc/fr/looking-for-group.md) | Annoncer, chercher et classer par semaines. |
| [Tables et campagnes](doc/fr/tables-and-campaigns.md) | Les outils de sécurité, les premiers pas et la demande inversée, les gabarits, l'annuaire de campagnes et les candidatures. |
| [Vie privée et conservation](doc/fr/privacy.md) | Combien de temps un message est gardé, supprimer une annonce, la purge, l'export et l'effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Les services à remplacer, et quand c'est stable. |
| [Tests](doc/fr/testing.md) | Les tests du bundle, sa cible de fuzz et son banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque classe et chaque service du bundle. |

## Démarrage rapide

```php
// config/bundles.php
Phil\MatchmakingBundle\PhilMatchmakingBundle::class => ['all' => true],
Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle::class => ['all' => true],
```

```yaml
# config/packages/phil_matchmaking.yaml, pour une seule transaction sur les tables des deux bundles
phil_matchmaking:
    store: doctrine
```

```php
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;

$found = $lookingForGroup->search($member, new TableSearch(
    PostKind::Table,
    PlacePreference::nearOrOnline('Montréal'),
    systems: ['srd-5.2'],
    languages: ['fr'],
    seats: Seats::of(2),
));
```

## Prérequis

PHP 8.5 ou une version plus récente, et Symfony 8.2 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
