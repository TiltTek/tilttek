<!-- phil-dev source-sha256=d54717c09c572d1fd87b20f73e49cea0aedd51d8a96445cd5ca21df00bfd90a2 -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekJournalBundle` | Le bundle : sa configuration `tilttek_journal`, et le module de vie privée quand `phil/privacy-bundle` est installé. |
| `Infrastructure\DependencyInjection\JournalServices` | Enregistre les services d'après la configuration, vérifiée à la compilation du conteneur. |
| `Infrastructure\Doctrine\DbalJournalStore` | Les entrées et leurs blocs sur une connexion DBAL, chacune à une version ; `authoredBy()` et `eraseAuthor()`. |
| `Infrastructure\Doctrine\JournalTables` | Les deux tables, pour la plateforme de la connexion. |
| `Infrastructure\Doctrine\JournalSchemaListener` | Ajoute les tables au schéma que l'ORM génère pour leur connexion. |
| `Infrastructure\Doctrine\Rows` | Lit les valeurs d'une ligne comme les pilotes les donnent ; interne. |
| `Infrastructure\Event\DispatchingObserver` | Remet chaque événement du journal au répartiteur d'événements de l'application. |
| `Infrastructure\Privacy\JournalPrivacy` | Exporte et efface les entrées d'un membre pour `phil/privacy-bundle`. |

Chaque classe se trouve sous `Tilttek\JournalBundle`. Les services que le bundle définit à partir de `tilttek/journal` et
`tilttek/player-knowledge` — `Journal`, `MarkdownExport`, `InMemoryJournalStore`, `Knowledge` — sont documentés par ces
bibliothèques.
