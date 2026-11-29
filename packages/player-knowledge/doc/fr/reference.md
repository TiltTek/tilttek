<!-- phil-dev source-sha256=58028b0026313d11dcb4fc109c226d84648e7946b159727326d14725d204e9f5 -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Savoir

| Type | Rôle |
|---|---|
| `Knowledge` | Le service : enregistrer, obtenir, lister, retitrer et supprimer des secrets ; révéler, partager, retirer, oublier ; qui sait, ce qu'une perspective a appris, son instantané, ce qu'un joueur sait hors personnage. |
| `Secret` | Un secret d'une campagne : son titre, son origine et sa version. |
| `Origin` | L'endroit où vit le texte d'un secret : un genre et une référence. |
| `Knower` | Un personnage, un joueur, tous les personnages ou tous les joueurs, et sa clé. |
| `KnowerKind` | Personnage ou joueur. |
| `Revelation` | Un secret révélé à un connaisseur : quand, par qui, comment, pendant quelle séance, de la part de quel personnage. |
| `Means` | Comment un secret a été connu : raconté, découvert, document remis aux joueurs ou partagé. |
| `Perspective` | De qui une page lit le savoir : le maître de jeu, un personnage, un joueur à la table, un joueur. |
| `KnowledgeSnapshot` | Ce qu'une perspective sait d'une campagne, lu une fois : sait, sait tout, depuis, filtre. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\KnowledgeStoreInterface` | Garde les secrets à une version et leurs révélations. |
| `Contract\KnowledgeObserverInterface` | Informé des événements du savoir d'une campagne. |
| `Store\InMemoryKnowledgeStore` | Les secrets et les révélations en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\KnowledgeEventInterface` | Chaque événement. |
| `Event\SecretRecorded` | Un secret a été enregistré. |
| `Event\SecretChanged` | Le titre ou l'origine d'un secret a changé. |
| `Event\SecretRemoved` | Un secret a été effacé, avec ses révélations. |
| `Event\SecretRevealed` | Un secret a été révélé à des connaisseurs, par clé, avec le moyen. |
| `Event\RevelationRetracted` | Une révélation a été retirée. |
| `Event\KnowerForgotten` | Toutes les révélations faites à un connaisseur ont été effacées. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\PlayerKnowledgeExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidKnowledge` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\KnowledgeRefused` | Un appel bien formé mais non permis. |
| `Exception\SecretNotFound` | Aucun secret n'a l'identifiant. |
| `Exception\KnowledgeConflict` | Ce qui est gardé a changé depuis la lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme d'un identifiant. Interne. |
| `Internal\Text` | La forme d'un titre. Interne. |
