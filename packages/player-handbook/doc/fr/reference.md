<!-- phil-dev source-sha256=b1265d0c5d474c5f78c34ad2856c75eee9c8f001716b2786f87e75f109afea8d -->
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
| `PlayerHandbook` | Le service : `publish()`, `edition()`, `readFor()`, `changesFor()`, `markRead()`, `lastRead()`, `forget()`. |
| `Contract\HandbookStoreInterface` | Garde les éditions et la dernière lecture de chaque joueur. |
| `Store\InMemoryHandbookStore` | Le magasin des tests. |
| `Exception\PlayerHandbookExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidHandbook` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\HandbookConflict` | Une édition que le manuel ne peut pas prendre. |
| `Exception\HandbookNotFound` | Aucun manuel, ou aucune édition de ce numéro. |
