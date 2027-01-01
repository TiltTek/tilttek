<!-- phil-dev source-sha256=3befaae9af20d9133159b27d2b668c0dd140cd7c1bc4bc7b8b732f4bab1bf6f2 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Game` | Une partie jouée par messages : meneur, rythme, jours avant l'archivage d'une scène tranquille, liens permis. |
| `Player` | Un membre assis à la partie, avec l'identifiant de la fiche de son personnage et son nom. |
| `Absence` | Une absence déclarée d'avance ; `covers()`, `sameAs()`. |
| `Scene` | Un fil de scène, ses participants, son tour, son nombre de messages, son résumé et sa révision : `isOpen()`, `isParticipant()`, `lastActivity()`, `withParticipants()`, `afterPost()`, `turnPassed()`, `summarized()`, `archived()`, `reopened()`, `readAs()`. |
| `SceneStatus` | Ouverte ou archivée. |
| `TurnMode` | Libre ou à tour de rôle. |
| `Post` | Un message d'une scène, avec son personnage, ses destinataires et ses jets : `isHidden()`, `isReadBy()`, `edited()`, `hidden()`. |
| `PostKind` | En personnage, hors personnage, geste ou chuchotement ; `isInCharacter()`. |
| `Roll` | Une expression de dés lancée à l'envoi de son message, avec chaque dé. |
| `Turn` | À qui c'est le tour, depuis quand et jusqu'à quand ; `isLate()`. |
| `PaceStatus` | Où un joueur en est du rythme de la table. |
| `PlayByPost` | Le service : `createGame()`, `game()`, `seat()`, `unseat()`, `players()`, `declareAbsence()`, `absences()`, `isAbsent()`, `openScene()`, `scene()`, `scenes()`, `summarize()`, `invite()`, `uninvite()`, `post()`, `edit()`, `hide()`, `thread()`, `turn()`, `skipTurn()`, `archive()`, `reopen()`, `archiveQuiet()`, `pace()`. |
| `Contract\PbpStoreInterface` | Garde les parties, les joueurs, les absences, les scènes et les messages. |
| `Store\InMemoryPbpStore` | Le magasin des tests. |
| `Exception\PbpExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidPbp` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\PbpConflict` | Un changement que la partie ne peut pas prendre. |
| `Exception\TurnChanged` | Le tour à passer est fini ; `$turn` est celui de maintenant. |
| `Exception\NotAllowed` | Un membre qui ne peut pas faire ceci. |
| `Exception\GameNotFound` | Aucune partie. |
| `Exception\SceneNotFound` | Aucune scène. |
| `Exception\PostNotFound` | Aucun message à cette place. |
