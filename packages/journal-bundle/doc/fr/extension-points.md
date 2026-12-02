<!-- phil-dev source-sha256=a336cd7a743b6385b77770c6225b81a17b08e7ce2800b6e4053de088e8b9a54d -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Écrire et lire les journaux | Injecter `Tilttek\Journal\Journal`. |
| Exporter des entrées en Markdown | Injecter `Tilttek\Journal\Export\MarkdownExport`, dont les liens sont réglés par `markdown.page_link`. |
| Garder les secrets des campagnes | Nommer le magasin dans `knowledge_store`, ou définir `Tilttek\PlayerKnowledge\Knowledge`. |
| Relier des noms à des pages | Implémenter `Tilttek\Journal\Contract\PageDirectoryInterface` et la nommer dans `pages_service`. |
| Rédiger des résumés en brouillon d'après la séance | Implémenter `Tilttek\Journal\Contract\SessionEventSourceInterface` et la nommer dans `session_events_service`. |
| Agir sur ce qui s'est passé | Écouter les événements de `tilttek/journal` ([Événements](events.md)). |
| Garder les entrées ailleurs | Faire de `Tilttek\Journal\Contract\JournalStoreInterface` un alias de votre propre magasin. |
| Annoncer les événements autrement | Faire de `Tilttek\Journal\Contract\JournalObserverInterface` un alias de votre propre observateur. |
| Dire qui peut écrire ou lire | Le vérifier dans l'application avant d'appeler `Journal`. |

## Services et alias

| Id | Service | Public |
|---|---|---|
| `Tilttek\Journal\Journal` | Le journal. | oui |
| `Tilttek\Journal\Export\MarkdownExport` | L'export Markdown. | oui |
| `Tilttek\Journal\Contract\JournalStoreInterface` | Alias de `DbalJournalStore`, ou de `InMemoryJournalStore` avec `store: memory`. | oui |
| `Tilttek\Journal\Contract\JournalObserverInterface` | Alias de `DispatchingObserver`. | oui |
| `Tilttek\PlayerKnowledge\Knowledge` | Sur le magasin de `knowledge_store`, quand il est défini. | oui |
| `Tilttek\JournalBundle\Infrastructure\Doctrine\JournalSchemaListener` | Étiqueté `doctrine.event_listener` sur `postGenerateSchema`, avec l'ORM. | non |
| `Tilttek\JournalBundle\Infrastructure\Privacy\JournalPrivacy` | Étiqueté `phil_privacy.exporter` et `phil_privacy.eraser`, avec le bundle de vie privée. | non |

## Qui peut écrire ou lire

`Journal` lit chaque entrée pour un seul `Reader` — une personne et le `KnowledgeSnapshot` de ce qu'elle sait — et lui
cache ce qui n'est pas pour elle. Qui peut rédiger, écrire, publier ou retirer une entrée, c'est à l'application de le
vérifier : l'auteur et le maître de jeu, selon ce que décide un *voter* de sécurité ou une vérification dans le
contrôleur.
