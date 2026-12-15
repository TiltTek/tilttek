# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the handbooks | Implement `Contract\HandbookStoreInterface`; the service checks every rule before it writes, `saveEdition()` refuses an edition whose number does not follow the latest kept, and `forgetReader()` forgets only the last read of the player. |
| Build the sections | Read the house rules, the revealed pages, the character options and the safety tools of the table, and build a `Section` of each, with the same key from one edition to the next. |
| Render the handbook | Render the sections of a `PlayerView` as a page, or pass them to phil/paged-media for a PDF, with `attributions()` as the credits page. |
| Decide who publishes | Check it in the application before `publish()`; the edition records who did. |
