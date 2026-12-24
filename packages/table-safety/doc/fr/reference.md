<!-- phil-dev source-sha256=08e7b125be5e93906021b1a60ca522892de19ba9b8bbbeaee3e2ae17e78f16ca -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `TableSafety` | Le service : réglages, réponses, entente, pacte, signaux, alertes en attente d'être vues, points d'étape, étoiles et souhaits, export et effacement. |
| `TableSettings` | Ce qu'une table a choisi : outils, signaux nominatifs, qui voit les signaux, thèmes ajoutés, séance zéro. |
| `TableThemes` | Les thèmes sur lesquels une table répond : ceux d'un catalogue et les siens. |
| `SafetyTool` | Les outils, avec leurs crédits et leurs signaux. |
| `Boundary` | Une ligne ou un voile. |
| `LinesAndVeils` | Les limites d'un participant, par thème. |
| `ConsentLevel` | Vert, jaune ou rouge. |
| `ConsentChecklist` | Les niveaux d'un participant, par thème. |
| `Participation` | Les réponses d'un participant à une table. |
| `TableAgreement` | La réponse la plus stricte de chaque thème à partir de chaque réponse, anonyme, ses préférences d'avertissement, et le sommaire montré aux gens. |
| `AgreementSummary` | L'entente montrée aux gens, par groupes entiers d'un seuil de participants. |
| `RespondentThreshold` | Le seuil des sommaires montrés aux gens, 3 par défaut, et sa vérification. |
| `SessionZero\QuestionKind` | Texte, une option, plusieurs options. |
| `SessionZero\Question` | Une question, traduite ou écrite par le meneur de jeu. |
| `SessionZero\Template` | Les questions d'une séance zéro ; `keep()` donne ce qu'elles prennent encore de réponses antérieures. |
| `SessionZero\Templates` | Les gabarits intégrés. |
| `SessionZero\Answers` | Les réponses d'un participant à une séance zéro, avec le texte des questions écrites par le meneur. |
| `SessionZero\Pact` | Les réponses d'une table, rassemblées sans leurs auteurs, par groupes entiers d'un seuil de participants. |
| `Signal\SignalKind` | Les signaux de la partie. |
| `Signal\Audience` | La table, ou le meneur de jeu seul. |
| `Signal\Signal` | Un signal levé à une table. |
| `Signal\AlertPage` | Une page des alertes en attente d'être vues, et ce après quoi demander la suivante. |
| `Signal\CheckInTally` | Les réponses au dernier point d'étape, comptées. |
| `Feedback\StarsAndWishes` | Les étoiles et les souhaits d'un participant. |
| `Feedback\Feedback` | Les étoiles et les souhaits d'un participant pour une séance ; `vacated()` est la place sans la personne. |
| `Feedback\FeedbackSummary` | Les étoiles et les souhaits d'une séance, sans leurs auteurs, par groupes entiers d'un seuil de participants. |
| `Contract\TableStore` | Où les réglages sont gardés. |
| `Contract\ParticipationStore` | Où les réponses sont gardées. |
| `Contract\SignalStore` | Où les signaux sont gardés. |
| `Contract\FeedbackStore` | Où les étoiles et les souhaits sont gardés. |
| `Contract\SignalObserver` | Informé de chaque signal levé ou vu. |
| `Store\InMemoryTableStore`, `InMemoryParticipationStore`, `InMemorySignalStore`, `InMemoryFeedbackStore` | Les stockages en mémoire. |
| `Exception\TableSafetyException` | Toute exception de la bibliothèque. |
| `Exception\InvalidAnswer` | Une valeur que la bibliothèque refuse. |
| `Exception\ToolNotEnabled` | Un outil que la table n'utilise pas. |
| `Exception\NotGameMaster` | Un point d'étape demandé par quelqu'un d'autre que le meneur de jeu. |
| `Exception\StaleCheckIn` | Une réponse à un point d'étape qui n'est plus le dernier de la table, ou à aucun. |
