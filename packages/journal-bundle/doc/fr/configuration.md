<!-- phil-dev source-sha256=5f11917e72b803cbe543496880147681ea94c70ef479e8743c571baec392743f -->
# Configuration

Chaque clé de `tilttek_journal`, avec sa valeur par défaut :

```yaml
tilttek_journal:
    # Where the entries are kept: "doctrine", or "memory" for tests.
    store: doctrine
    # The Doctrine DBAL connection of the entries.
    connection: default
    # The service that keeps the secrets of the campaigns, implementing
    # Tilttek\PlayerKnowledge\Contract\KnowledgeStoreInterface; null when the application defines
    # Tilttek\PlayerKnowledge\Knowledge itself.
    knowledge_store: ~
    # The service that links the names of the blocks to pages, implementing
    # Tilttek\Journal\Contract\PageDirectoryInterface; null to leave them as text.
    pages_service: ~
    # The service that sums up what happened in a session, implementing
    # Tilttek\Journal\Contract\SessionEventSourceInterface; null when no summary is assembled.
    session_events_service: ~
    markdown:
        # Where an exported link to a page leads, the identifier of the page in place of "%s".
        page_link: '%s.md'
    privacy:
        # The kind of the author a data subject of phil/privacy-bundle stands for: "member" makes subject 44 the author
        # "member:44".
        member_kind: member
        # What becomes of the published session summaries every reader sees, when their author is erased: "delete", or
        # "keep" under a pseudonym.
        session_summaries: delete
```

Le conteneur refuse de se compiler, en donnant la raison, devant un `page_link` qui ne contient aucun `%s` ou qui
contient un autre `%`, et devant un `member_kind` qui n'est pas composé de 1 à 64 lettres minuscules, chiffres, `_` ou
`-` et qui ne commence pas par une lettre.

## Dans les tests

`store: memory` garde les entrées dans `Tilttek\Journal\Store\InMemoryJournalStore`, aussi longtemps que le conteneur
vit, sans les tables, l'écouteur de schéma ni le module de vie privée :

```yaml
when@test:
    tilttek_journal:
        store: memory
```

## Les auteurs

Le journal prend les identifiants que l'application lui donne : un auteur, un journal, un sujet. Le module de vie
privée trouve les entrées d'un membre sous `<member_kind>:<subject>` ; une application qui efface ses membres par
`phil/privacy-bundle` écrit donc ses auteurs ainsi, `member:44`.
