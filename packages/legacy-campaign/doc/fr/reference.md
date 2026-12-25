<!-- phil-dev source-sha256=4a69ac77cd2af5c7765de5f481cb5243738bf421c716ba7e6c96e78332f7ca67 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Element` | Ce que la campagne change pour de bon, dans sa boîte ou en jeu dès le début. |
| `ElementStatus` | Verrouillé, débloqué ou détruit. |
| `Sticker` | Une marque permanente sur un élément : un slug et un texte. |
| `Occasion` | Quand un changement a eu lieu, qui l'a noté, sa séance, sa note et, pour un rattrapage, la séance où il aurait dû arriver : `isCatchUp()`, `forConsequences()`. |
| `Condition` | Ce qui ouvre une enveloppe : `unlocked()`, `destroyed()`, `marked()`, `week()`, `allOf()`, `anyOf()`, `manual()` ; `fromArray()`, `isMetBy()`, `elements()`. |
| `ConditionKind` | Les formes d'une condition. |
| `Envelope` | Une enveloppe scellée : son libellé, sa condition, son contenu et les éléments qu'elle débloque. |
| `ChangeKind` | Débloqué, détruit, marqué, enveloppe ouverte, ou semaine commencée. |
| `PermanentChange` | Une ligne du journal : séquence, sorte, sujet, occasion, autocollant, cause, semaine. |
| `CampaignState` | La campagne rejouée depuis son journal : `replay()`, `with()`, `status()`, `isRevealed()`, `stickers()`, `hasSticker()`, `isOpened()`, `week()`, `sequence()`, `changedAt()`. |
| `LegacyCampaign` | Le service : `addElement()`, `element()`, `addEnvelope()`, `envelope()`, `unlock()`, `destroy()`, `mark()`, `open()`, `startNextWeek()`, `state()`, `journal()`, `sheet()`, `export()`, `restore()`. |
| `CampaignExport` | Une campagne entière relue depuis l'export de son meneur : `read()`. |
| `Perspective` | Le meneur, ou les joueurs. |
| `Sheet` | La campagne d'un coup d'œil pour une perspective : `withStatus()`, `opened()`, `sealed()` ; JSON. |
| `SheetElement` | Un élément d'une feuille, son état et ses autocollants. |
| `EnvelopeView` | Une enveloppe telle qu'une perspective la voit. |
| `Contract\LegacyCampaignStoreInterface` | Garde les éléments, les enveloppes et les journaux. |
| `Store\InMemoryLegacyCampaignStore` | Le magasin des tests. |
| `Exception\LegacyCampaignExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidLegacyCampaign` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\LegacyConflict` | Un changement que la campagne ne peut pas prendre. |
| `Exception\ElementNotFound` | Aucun élément. |
| `Exception\EnvelopeNotFound` | Aucune enveloppe. |
