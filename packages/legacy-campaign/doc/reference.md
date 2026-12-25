# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Element` | Something the campaign changes for good, in its box or in play from the start. |
| `ElementStatus` | Locked, unlocked or destroyed. |
| `Sticker` | A permanent mark on an element: a slug and a text. |
| `Occasion` | When a change happened, who wrote it down, its session, its note and, for one caught up, the session it was due in: `isCatchUp()`, `forConsequences()`. |
| `Condition` | What opens an envelope: `unlocked()`, `destroyed()`, `marked()`, `week()`, `allOf()`, `anyOf()`, `manual()`; `fromArray()`, `isMetBy()`, `elements()`. |
| `ConditionKind` | The shapes of a condition. |
| `Envelope` | A sealed envelope: its label, its condition, its content and the elements it unlocks. |
| `ChangeKind` | Unlocked, destroyed, marked, envelope opened, or week started. |
| `PermanentChange` | One line of the journal: sequence, kind, subject, occasion, sticker, cause, week. |
| `CampaignState` | The campaign replayed from its journal: `replay()`, `with()`, `status()`, `isRevealed()`, `stickers()`, `hasSticker()`, `isOpened()`, `week()`, `sequence()`, `changedAt()`. |
| `LegacyCampaign` | The service: `addElement()`, `element()`, `addEnvelope()`, `envelope()`, `unlock()`, `destroy()`, `mark()`, `open()`, `startNextWeek()`, `state()`, `journal()`, `sheet()`, `export()`, `restore()`. |
| `CampaignExport` | A whole campaign read back from the export of its game master: `read()`. |
| `Perspective` | The game master, or the players. |
| `Sheet` | The campaign at a glance for one perspective: `withStatus()`, `opened()`, `sealed()`; JSON. |
| `SheetElement` | One element of a sheet, its status and its stickers. |
| `EnvelopeView` | One envelope as a perspective sees it. |
| `Contract\LegacyCampaignStoreInterface` | Keeps the elements, the envelopes and the journals. |
| `Store\InMemoryLegacyCampaignStore` | The store of the tests. |
| `Exception\LegacyCampaignExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLegacyCampaign` | A value out of its shape or its bounds. |
| `Exception\LegacyConflict` | A change the campaign cannot take. |
| `Exception\ElementNotFound` | No element. |
| `Exception\EnvelopeNotFound` | No envelope. |
