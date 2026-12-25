<!-- phil-dev source-sha256=a5cbeedbe82de4f8dd644fab3d3194b72702483b4153bea682c9cc77e51dbd42 -->
# Tilttek Session Scheduler Bundle

[English](README.md)

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/session-scheduler-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/session-scheduler-bundle)

**Les séances d'une campagne dans une application Symfony : dates récurrentes, présences et absences, maîtres de jeu
remplaçants, rappels et un calendrier iCalendar par personne.**

tilttek/session-scheduler-bundle apporte `tilttek/session-scheduler` à une application Symfony où des tables jouent des
campagnes. La bibliothèque porte les règles — la série, ses dates, les absences, le quorum, les rappels à envoyer — ; le
bundle ajoute les tables de la base, les pages, les droits, la remise des rappels, une adresse de calendrier par membre
et les demandes sur les données personnelles. Une application sans Symfony utilise la bibliothèque seule.

- **Une série, puis ses séances.** Un maître de jeu dit à quelle fréquence la table se réunit, et prévoit les séances
  jusqu'à un jour. Prévoir de nouveau n'ajoute que ce qui est nouveau.
- **Une réponse en un geste.** Un joueur dit qu'il vient ou qu'il est absent. Une absence après le préavis est notée
  quand même, marquée en retard pour les maîtres de jeu.
- **Deux réponses en même temps.** Les deux sont gardées : un changement fait pendant que la séance change est refait
  sur ce qu'elle est devenue.
- **Un report, entier ou pas du tout.** La séance et les suivantes bougent toutes, ou aucune.
- **Un remplaçant pour une séance**, qui lit cette séance et rien d'autre de la série.
- **Des rappels qui partent une fois.** Remis toutes les quelques minutes, vérifiés de nouveau juste avant : aucun
  rappel pour un membre absent entre-temps, ni pour une séance annulée.
- **Une adresse de calendrier par membre**, qu'une application de calendrier lit sans se connecter, et que le membre
  retire.
- **Fonctionne sans JavaScript**, en anglais et en français.

## État

| Partie | État |
|---|---|
| Les séries, les séances et les réponses, sur Doctrine | Fait et testé |
| Les pages d'un joueur et d'un maître de jeu | Fait et testé |
| Les rappels, par une commande ou Symfony Scheduler | Fait et testé |
| L'adresse de calendrier et son fichier iCalendar | Fait et testé |
| L'exportation et l'effacement par `phil/privacy-bundle` | Fait et testé |

Le bundle n'envoie aucun courriel et ne publie rien sur Discord : l'application le fait, à partir des rappels et des
événements. Une séance annulée ne revient pas.

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation, les routes, le pare-feu et l'horaire. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec sa valeur par défaut. |
| [Écrans](doc/fr/screens.md) | Chaque page, qui l'ouvre et ce qu'elle refuse. |
| [Rappels](doc/fr/reminders.md) | Quand un rappel part, et vers qui. |
| [Calendrier](doc/fr/calendar.md) | L'adresse secrète d'un membre et le fichier qu'elle donne. |
| [Réserver un maître de jeu](doc/fr/gm-booking.md) | Les séances payées, avec `phil/reservation-bundle`. |
| [Base de données](doc/fr/database.md) | Les six tables, les migrations et les écritures simultanées. |
| [Vie privée](doc/fr/privacy.md) | Ce qui est gardé d'un membre, qui le lit, son exportation et son effacement. |
| [Points d'extension](doc/fr/extension-points.md) | Les ports, les services, les événements et les gabarits. |
| [Tests](doc/fr/testing.md) | Comment une application teste ses propres services avec le bundle. |
| [Référence](doc/fr/reference.md) | Les classes, les routes et les fonctions Twig. |

## Démarrage rapide

```php
// config/bundles.php
Tilttek\SessionSchedulerBundle\TilttekSessionSchedulerBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    session_access: App\Session\Access
    campaign_directory: App\Session\Campaigns
    member_directory: App\Session\Members
```

```yaml
# config/routes/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    resource: '@TilttekSessionSchedulerBundle/config/routes.php'
    prefix: /sessions
```

Toutes les pages sont refusées tant que `session_access` ne nomme pas un service : les [points
d'extension](doc/fr/extension-points.md) en montrent un.

## Prérequis

PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8 ou une version
plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md)
et le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la [politique de
sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
