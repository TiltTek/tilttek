<!-- phil-dev source-sha256=0773d749dd7a13d5908163b08c62916beb984fa5dea3e6fc64dd8042a6c90829 -->
# tilttek/journal-bundle

**Le journal d'une campagne dans une application Symfony : les entrées et leurs blocs gardés en base de données à une
version, leurs événements répartis, les entrées d'un membre exportées et effacées.**

tilttek/journal-bundle intègre `tilttek/journal` à Symfony. Il garde les entrées des journaux — résumés de séance,
journaux de personnages, jeu en solo, ce que les joueurs retiennent des parties qu'ils ont consignées — et leurs blocs
dans deux tables d'une connexion Doctrine DBAL, ajoutées au schéma que l'ORM génère pour que les migrations de
l'application les créent. Chaque changement est écrit à la version sur laquelle il a été fait, comparée dans l'`UPDATE`
même : deux rédacteurs simultanés se distinguent, et le second relit l'entrée. Un journal se lit en deux requêtes, quelle
que soit sa taille.

Le bundle définit `Journal` parmi les services de l'application : le magasin des secrets des campagnes de
`tilttek/player-knowledge`, qui cache chaque bloc aux lecteurs qui ne le connaissent pas, l'annuaire qui relie les noms
des blocs à des pages, et la source qui résume ce qui s'est passé pendant une séance. Les événements atteignent le
répartiteur d'événements de l'application, par identifiants seulement. `MarkdownExport` écrit ses liens vers les pages
là où la configuration le dit. Un membre qui part est exporté et effacé par `phil/privacy-bundle`, les résumés de séance
publiés étant gardés sous un pseudonyme quand l'application le demande.

Il s'adresse à une application Symfony dont les tables gardent un journal — l'histoire d'une campagne telle que chaque
joueur peut la lire.

Il exige DependencyInjection et Config de Symfony, Doctrine DBAL, le répartiteur d'événements PSR, `tilttek/journal` et
`tilttek/player-knowledge`. L'ORM et `phil/privacy-bundle` sont facultatifs : l'écouteur de schéma et le module de vie
privée ne sont enregistrés que s'ils sont installés.

La conception suit celle des autres bundles du monodépôt : un `AbstractBundle` avec sa configuration, des services
déclarés par `JournalServices`, un magasin DBAL et le magasin en mémoire de la bibliothèque pour les tests, des tables
ajoutées par un écouteur de schéma.

## État

| Partie | État |
|---|---|
| Configuration `tilttek_journal` : magasin, connexion, secrets, pages, événements de séance, liens Markdown, effacement d'un membre | Implémenté et testé |
| `DbalJournalStore`, avec ses deux tables, sur les schémas SQLite, PostgreSQL, MySQL et MariaDB | Implémenté et testé |
| Les tables dans le schéma que l'ORM génère, pour les migrations | Implémenté et testé |
| Les événements par le répartiteur de l'application | Implémenté et testé |
| Export et effacement d'un membre pour `phil/privacy-bundle` | Implémenté et testé |
| Le magasin DBAL sur des serveurs MySQL 8.4 et PostgreSQL 17 | Implémenté et testé |
| Les pages, les formulaires et l'éditeur des entrées | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, activation du bundle, la migration, les secrets des campagnes. |
| [Configuration](doc/fr/configuration.md) | Chaque clé de `tilttek_journal`, avec sa valeur par défaut. |
| [Les entrées en base de données](doc/fr/database.md) | Les tables, les index, les rédacteurs simultanés, ce que coûte une lecture. |
| [Événements](doc/fr/events.md) | Écouter les événements du journal. |
| [Vie privée](doc/fr/privacy.md) | L'export et l'effacement d'un membre, et ce qu'ils laissent. |
| [Points d'extension](doc/fr/extension-points.md) | Les services, alias et étiquettes que l'application utilise. |
| [Tests](doc/fr/testing.md) | Les tests du bundle, son banc d'essai, et le test d'une application. |
| [Référence](doc/fr/reference.md) | Chaque classe du bundle, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/journal-bundle
```

```yaml
# config/packages/tilttek_journal.yaml
tilttek_journal:
    knowledge_store: App\Knowledge\DoctrineKnowledgeStore
    pages_service: App\Wiki\WikiPages
```

```php
use Tilttek\Journal\Block;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Journal;

final readonly class WriteTheSummary
{
    public function __construct(private Journal $journal) {}

    public function __invoke(string $id, string $campaign, string $session, string $member): void
    {
        $draft = $this->journal->draft($id, $campaign, Genre::Session, $member, 'The siege of the mill', $session);
        $this->journal->write($id, $draft->version, [new Block('b1', 'We held [[The Mill|the mill]] until dawn.')]);
    }
}
```

Ensuite, `bin/console doctrine:migrations:diff` écrit la migration des tables du journal.

## Prérequis

PHP 8.5 ou plus récent, Symfony 8.2, Doctrine DBAL 4.6.

## Contribuer

Les contributions sont bienvenues sur le monodépôt PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et le
[code de conduite](CODE_OF_CONDUCT.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, faisant affaire sous le nom Le Gnome Archiviste ; un projet Tilttek. Voir [LICENSE](LICENSE).
