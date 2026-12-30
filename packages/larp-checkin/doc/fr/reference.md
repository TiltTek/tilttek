<!-- phil-dev source-sha256=52f1fb04a0575a412f3b25deef5762a2fb87cdcbb858f7be688c7e76b342798e -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Participant` | Qui tient un titre d'accès de la partie : participant, rôle, faction, majorité et décharge. |
| `Role` | Ce sous quoi vient un participant : `Player`, `NonPlayer` ou `Staff`. |
| `Contract\Roster` | Les participants d'une partie, par titre. |
| `Store\InMemoryRoster` | Une liste de participants gardée en mémoire. |
| `LarpAttributes` | Ce que lisent les règles d'entrée du porteur d'un titre. |
| `EntryRules` | Ce qu'il faut à un participant pour passer un point de contrôle ; son expression et ses refus. |
| `EntryRulebook` | Les règles de chaque point de contrôle d'une partie. |
| `CheckinBundle\LarpCredentialAttributes` | Le `CredentialAttributes` du bundle : `LarpAttributes` sous `attributes['larp']`. |
| `CheckinBundle\RulebookAdmissionRules` | L'`AdmissionRules` du bundle : les expressions d'un `EntryRulebook`. |
| `EntryDesk` | Pourquoi le porteur d'un titre ne peut pas passer un point de contrôle. |
| `EntryRefusal` | Une raison de garder un participant dehors, et son explication. |
| `SiteRegister` | La liste de sécurité, la présence et chaque passage, lus dans le registre. |
| `Presence` | Un participant tel que les portes l'ont vu. |
| `AttendanceAwards` | Le don d'expérience d'une partie à tous ceux qui sont venus. |
| `ExperienceAward` | Un don : partie, points, auteur, raison, instant et bénéficiaires. |
| `Progression\ExperienceJournal` | Écrit un don dans le journal de tilttek/activity, une activité par participant, et en reprend une. |
| `Progression\ExperienceSubjects` | Le contrat qui dit à qui va l'expérience des participants. |
| `Progression\ExperienceSubject` | Le membre, et son personnage quand une piste suit les personnages. |
| `Progression\ExperienceReport` | Ce qu'a fait l'écriture d'un don, participant par participant. |
| `Exception\LarpCheckinExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidLarpCheckin` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\AwardRefused` | Un don à personne. |
