<!-- phil-dev source-sha256=aaca67376bf5683a1d7a54f909cf6c1a9723a5bce1c111f16c9026c44fcca495 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle` | Le bundle : sa configuration `tilttek_looking_for_group` et ses services. |
| `Application\LookingForGroup` | Annoncer, modifier et chercher par `Matchmaking` : `post()`, `postFromTemplate()`, `edit()`, `search()`, `suggestsSafetyTool()`, `onboard()`, `requestTable()`, `campaigns()`, `apply()`, `withdraw()`, `forget()`, `applicationMessage()`, `otherTablesOf()`. Un service public. |
| `Application\PostRecords` | Ce que les membres ont écrit, à qui c'est et quand ça part : `postsOf()`, `applicationsOf()`, `forgetPost()`, `forgetApplication()`, `forgetMember()`, `purge()`. Un service public. |
| `Domain\TableSearch` | Ce que cherche une recherche, son chevauchement minimal et sa limite ; `criteria()`. |
| `Domain\TableMatches` | Ce que rend une recherche : `$matches`, `$partial`, `isEmpty()` ; se parcourt et se compte. |
| `Domain\TableMatch` | Une annonce trouvée : l'annonce telle que qui cherche peut la voir, ses détails, les minutes partagées. |
| `Domain\OnboardingAnswers` | Les réponses d'une personne nouvelle : `search()`, `reverseRequest()`. |
| `Domain\Contract\RecordLedger` | Qui a écrit chaque annonce et chaque message, et quand, lu page par page. |
| `Domain\Contract\UnitOfWork` | Des écritures qui tiennent ensemble ou pas du tout. |
| `Domain\LedgerEntry`, `Domain\RecordKind` | Une entrée du registre, pour une annonce ou une candidature. |
| `Domain\PurgeResult` | Ce qu'une purge a retiré : `$posts`, `$messages`. |
| `Domain\Exception\StoredRowUnreadable` | Une rangée d'une table contient une valeur que le bundle n'écrit jamais ; le message nomme la table et la colonne, jamais la valeur. |
| `Infrastructure\Doctrine\LookingForGroupTables` | Les trois tables sous un préfixe : `details()`, `messages()`, `ledger()`, `configure()`. |
| `Infrastructure\Doctrine\DbalTableDetails` | Les détails des annonces dans Doctrine DBAL. |
| `Infrastructure\Doctrine\DbalApplicationMessages` | Les messages des candidatures dans Doctrine DBAL. |
| `Infrastructure\Doctrine\DbalRecordLedger` | Le registre dans Doctrine DBAL. |
| `Infrastructure\Doctrine\DbalUnitOfWork` | Une transaction de la connexion, imbriquée quand une autre est déjà ouverte. |
| `Infrastructure\Doctrine\LookingForGroupSchemaListener` | Ajoute les tables au schéma que génère l'ORM. |
| `Infrastructure\Memory\InMemoryLedger` | Le registre du magasin « memory », pour les tests et les démonstrations, à côté des magasins en mémoire de `tilttek/looking-for-group`. |
| `Infrastructure\EventListener\EndedApplicationListener` | Supprime le message d'une candidature refusée, échue ou terminée. |
| `Infrastructure\Console\PurgeCommand` | `tilttek:looking-for-group:purge`. |
| `Infrastructure\Privacy\LookingForGroupPrivacy` | L'export et l'effacement, module `tilttek_looking_for_group` de `phil/privacy-bundle`. |
