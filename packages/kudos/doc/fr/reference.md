<!-- phil-dev source-sha256=b5193bf12bcbef54a4cd537a9685250cc07a72e6e37e8f1c1d2022b1a8ea35fa -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Kudos` | Donne, refuse, retire et annule des remerciements ; lit ce qu'un membre a reçu et donné ; compte ce qu'il a donné ; annonce de nouveau un remerciement sur lequel un observateur a échoué |
| `Message` | Un message fixe : nom, clé de traduction et texte anglais |
| `Messages` | La liste fermée des messages, ses valeurs par défaut et celle de l'application |
| `Limits` | Le plafond quotidien, et la limite par destinataire sur une période |
| `Refusal` | Pourquoi un remerciement est refusé : soi-même, refusé, plafond quotidien, limite par destinataire |
| `Given` | Les remerciements donnés, et si cet appel les a donnés |
| `Thanks` | Des remerciements tels que leur donneur ou leur destinataire les lit |
| `ThanksPage` | Une page de remerciements, et la position après laquelle lire la suivante |
| `KudosGiven` | L'événement d'un remerciement donné, identifiants seulement |
| `KudosCancelled` | L'événement d'un remerciement retiré ou annulé, identifiants seulement |
| `Contract\KudosPreferences` | Si un destinataire accepte les remerciements d'un donneur |
| `Contract\MemberTimeZones` | Le fuseau horaire dans lequel la journée d'un membre est comptée |
| `Contract\KudosObserver` | Informé au moins une fois des remerciements donnés, une seule fois des remerciements annulés |
| `Contract\KudosNotices` | Où l'on garde les avis dus aux observateurs |
| `Contract\GiverLock` | Garde à part deux remerciements d'un même donneur |
| `Lock\InMemoryGiverLock` | Le verrou du donneur dans un seul processus |
| `Lock\SymfonyGiverLock` | Le verrou du donneur sur une fabrique `symfony/lock`, entre processus |
| `Notices\InMemoryKudosNotices` | Les avis dans un seul processus |
| `Preferences\AcceptAll` | Chaque membre accepte les remerciements de tout le monde |
| `TimeZone\SiteTimeZone` | La journée de chaque membre dans le fuseau horaire du site |
| `Exception\KudosException` et ses trois exceptions | [Exceptions](exceptions.md) |
