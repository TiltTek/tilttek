<!-- phil-dev source-sha256=eea9b680d4d0cff92b99cf17ddd6d5af74afb7745237eb24eb8bff3c06f0c894 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Party` | Un bout d'un lien, avec les secrets qui le cachent et sa version : `character()`, `npc()`, `with()`. |
| `PartyKind` | Un personnage d'un joueur, ou un PNJ. |
| `Direction` | Orienté ou réciproque. |
| `Attitude` | Une étiquette et un degré de -3 à +3 : `isFriendly()`, `isHostile()`, `equals()`. |
| `Change` | Un pas d'un historique : attitude, date, membre, séance, note : `equals()`. |
| `Relationship` | Un lien et son historique : `begin()`, `fromHistory()`, `changed()`, `withSecrets()`, `attitude()`, `attitudeAt()`, `since()`, `changedAt()`, `involves()`, `otherEnd()`, `isFeltBy()`, `excludes()`, `isSameLinkAs()`, `follows()`. |
| `Relationships` | Le service : `addParty()`, `updateParty()`, `party()`, `removeParty()`, `link()`, `relationship()`, `relationshipsOf()`, `change()`, `replaceSecrets()`, `unlink()`, `attitude()`, `explore()`, `exploreCampaign()`. |
| `Visibility` | Ce qu'un lecteur voit : `sees()`, `seesRelationship()`, `secretsOf()`. |
| `Graph` | Les personnages et les liens autour d'un personnage, ou d'une campagne : `has()`, `distance()`, `elements()` ; du JSON pour Cytoscape.js. |
| `Edge` | Un lien dessiné dans un graphe, avec son attitude au moment montré. |
| `Contract\RelationshipStoreInterface` | Garde les personnages et les liens. |
| `Store\InMemoryRelationshipStore` | Le magasin des tests. |
| `Exception\RelationshipsExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidRelationship` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\RelationshipConflict` | Un lien ou un personnage que la campagne ne peut pas tenir. |
| `Exception\PartyNotFound` | Aucun personnage, ou un que le lecteur ne peut pas voir. |
| `Exception\RelationshipNotFound` | Aucun lien. |
