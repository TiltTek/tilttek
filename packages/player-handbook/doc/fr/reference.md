<!-- phil-dev source-sha256=fe7ee545580b2ad6a2c1035b93d49dba63a0a29ae4f8f0072bdea2e75df59825 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `SectionKind` | Règles maison, univers, options de personnage ou outils de sécurité. |
| `Audience` | Qui lit une section : `gameMaster()`, `everyone()`, `players()` ; `includes()`. |
| `Attribution` | La source et la licence du texte d'une section. |
| `Section` | Une section du manuel, sa clé, sa sorte, son titre, son texte, son public et son attribution : `readsAs()`, `isSameAs()`. |
| `Edition` | Une édition publiée, toutes ses sections comprises : `section()`, `hasSameSectionsAs()`, `viewFor()`. |
| `PlayerView` | Une édition telle qu'un joueur la lit : `section()`, `attributions()`. |
| `ChangeKind` | Ajoutée, révisée ou retirée. |
| `Change` | Une section qui a changé pour un joueur : sa sorte de changement, sa clé et son titre. |
| `Changes` | Ce qui a changé pour un joueur entre deux éditions : `between()`, `isEmpty()`. |
| `PlayerHandbook` | Le service : `publish()`, `edition()`, `readFor()`, `sectionFor()`, `changesFor()`, `markRead()`, `lastRead()`, `forget()`. |
| `Contract\HandbookStoreInterface` | Garde les éditions et la dernière lecture de chaque joueur. |
| `Store\InMemoryHandbookStore` | Le magasin des tests. |
| `Exception\PlayerHandbookExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidHandbook` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\HandbookConflict` | Une édition que le manuel ne peut pas prendre. |
| `Exception\HandbookNotFound` | Aucun manuel, aucune édition de ce numéro, ou aucune section de cette clé que le joueur lise. |
