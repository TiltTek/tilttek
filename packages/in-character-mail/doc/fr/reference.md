<!-- phil-dev source-sha256=04dbac648ac8171624bfefc04ee918796e19d31cab8ef5b593db864fd1d57ed3 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Campaign` | Une campagne : meneur, le jour atteint, les jours que met une lettre ; `savedOn()`. |
| `Correspondent` | Un membre qui écrit en tant que son personnage, avec l'identifiant de sa fiche et son nom. |
| `Letter` | Une lettre telle que le meneur la lit : son texte clair, son chiffre, son état, ses lecteurs : `isRecipient()`, `reaches()`, `isDeliveredOn()`, `isInTransitOn()`, `isSealBroken()`, `savedFirst()`, `intercepted()`, `sentOn()`, `lost()`, `openedBy()`, `solvedByMember()`, `withdrawnFrom()`. |
| `LetterStatus` | Postée, interceptée ou perdue. |
| `Interception` | Par quelle main une lettre a été arrêtée, si elle a été ouverte, et quel jour. |
| `LetterView` | Une lettre telle qu'un membre la lit. |
| `InCharacterMail` | Le service : `createCampaign()`, `campaign()`, `advanceTo()`, `enrol()`, `withdraw()`, `correspondents()`, `send()`, `letter()`, `letters()`, `inTransit()`, `inbox()`, `outbox()`, `view()`, `open()`, `solve()`, `intercept()`, `release()`, `reschedule()`, `lose()`. |
| `Contract\GameCipherInterface` | Un chiffre du monde du jeu, donné par l'application. |
| `Contract\MailStoreInterface` | Garde les campagnes, les correspondants et les lettres. |
| `Store\InMemoryMailStore` | Le magasin des tests. |
| `Exception\MailExceptionInterface` | Toute exception de la bibliothèque. |
| `Exception\InvalidMail` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\MailConflict` | Un changement que la campagne ne peut pas prendre. |
| `Exception\NotAllowed` | Un membre qui ne peut pas faire cela. |
| `Exception\CampaignNotFound` | Aucune campagne. |
| `Exception\LetterNotFound` | Aucune lettre. |
