<!-- phil-dev source-sha256=9a1b380169b93ba663b7ec9951fb2e3af5b703396f91d0239e59066aca0494b0 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Contest` | Un concours : ses divisions dans l'ordre, sa fenêtre d'inscription, les inscriptions dont une personne peut faire partie, le changement de scène. |
| `Division` | Une division : son libellé, sa capacité, les secondes qu'une inscription a sur scène ; `byExperience()`. |
| `Entry` | Une inscription : ses porteurs, personnage, œuvre, temps de scène, musique et photos ; `photosShown()`, `photosPublished()`. |
| `PhotoConsent` | Ce qu'une inscription permet de ses photos : aucune, au sein du concours, publiées. |
| `Registrations` | Les inscriptions d'un concours, inscrites ou en attente ; `register()`, `withdraw()`, `restore()`. |
| `Status` | Inscrite ou en attente. |
| `RunningOrder` | L'ordre où les inscrites passent sur scène ; `draw()`, `of()`, `slots()`, `moveTo()`, `scratch()`. |
| `Slot` | La place d'une inscription dans l'ordre : sa position, la seconde où elle commence, ses secondes sur scène. |
| `Jury` | Les campagnes de phil/proposal-review : `criteria()`, `policy()`, `campaignId()`, `campaign()`, `proposals()`. |
| `PublicVote` | Le bulletin du public : `of()`, `onStage()`, `vote()`, `count()`. |
| `Vote` | Un vote : le badge et l'inscription. |
| `PublicVoteResult` | Le décompte : le `Result` de phil/poll, les votes laissés de côté, `winners()`. |
| `Awards` | `decide()` : les prix à partir des classements et du vote du public. |
| `Award` | Un prix : sa sorte, sa division, les inscriptions qui le partagent, sa note. |
| `AwardKind` | Meilleur du concours, gagnant de division, second de division, prix du public. |
| `ContestCodec` | Les formes stockées des inscriptions et d'un ordre de passage. |
| `Exception\CosplayContestExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidCosplayContest` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\RegistrationRefused` | Une inscription que le concours ne prend pas maintenant. |
| `Exception\UnknownEntry` | Une inscription ou une division inconnue. |
| `Exception\VoteRefused` | Un vote du public que le concours ne prend pas. |
