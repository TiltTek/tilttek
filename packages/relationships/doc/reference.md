# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Party` | One end of a link, with the secrets that hide it and its version: `character()`, `npc()`, `with()`. |
| `PartyKind` | A character of a player, or an NPC. |
| `Direction` | One-way or mutual. |
| `Attitude` | A label and a standing from -3 to +3: `isFriendly()`, `isHostile()`, `equals()`. |
| `Change` | One step of a history: attitude, date, member, session, note: `equals()`. |
| `Relationship` | A link and its history: `begin()`, `fromHistory()`, `changed()`, `withSecrets()`, `attitude()`, `attitudeAt()`, `since()`, `changedAt()`, `involves()`, `otherEnd()`, `isFeltBy()`, `excludes()`, `isSameLinkAs()`, `follows()`. |
| `Relationships` | The service: `addParty()`, `updateParty()`, `party()`, `removeParty()`, `link()`, `relationship()`, `relationshipsOf()`, `change()`, `replaceSecrets()`, `unlink()`, `attitude()`, `explore()`, `exploreCampaign()`. |
| `Visibility` | What one reader sees: `sees()`, `seesRelationship()`, `secretsOf()`. |
| `Graph` | The parties and links around a party, or of a campaign: `has()`, `distance()`, `elements()`; JSON for Cytoscape.js. |
| `Edge` | A link drawn in a graph, with its attitude at the moment shown. |
| `Contract\RelationshipStoreInterface` | Keeps the parties and the links. |
| `Store\InMemoryRelationshipStore` | The store of the tests. |
| `Exception\RelationshipsExceptionInterface` | Every exception of the library. |
| `Exception\InvalidRelationship` | A value out of its shape or its bounds. |
| `Exception\RelationshipConflict` | A link or a party the campaign cannot hold. |
| `Exception\PartyNotFound` | No party, or one the reader may not see. |
| `Exception\RelationshipNotFound` | No link. |
