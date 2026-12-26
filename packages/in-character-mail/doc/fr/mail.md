<!-- phil-dev source-sha256=643311a7a6c47d11c798217c012ca712901083eab862f51cfc7362f2a7f0037c -->
# Le courrier en personnage

## Campagnes et correspondants

Une `Campaign` a un seul meneur, qui la mène et écrit en tant que les personnages qu'il fait parler. Elle compte ses
propres jours dans `today` : le numéro d'un `Day` de tilttek/fantasy-calendar, ou tout compte de jours que tient la
table. `deliveryDays` fixe combien de jours de campagne une lettre met à arriver : trois par défaut, de 0, qui livre le
jour même, à 365.

Le meneur inscrit chaque `Correspondent` avec le personnage qu'il joue : l'identifiant de la fiche du personnage, gardé
sur chacune de ses lettres, et son nom, qui les signe. Une campagne a 50 correspondants, chaque membre et chaque
personnage une fois. `withdraw()` retire un correspondant : il n'écrit et ne reçoit plus de lettres, pas même celles
déjà en chemin vers lui, que liste `Letter::$withdrawnRecipients` ; il continue de lire celles qu'il a écrites et celles
qui l'avaient rejoint. Inscrit de nouveau, il reçoit les lettres écrites à partir de ce moment : une lettre en chemin
lors d'un retrait précédent reste hors de sa portée, même quand son jour arrive. Il peut être retiré de nouveau à tout
moment.

## Envoyer une lettre

`send()` écrit une lettre le jour que la campagne a atteint. Un correspondant signe avec son personnage ; le meneur
signe avec le nom du personnage qu'il fait parler, `npc`, et écrit à au moins un correspondant. Une lettre va à des
correspondants, `to`, et à des personnages du meneur, `toNpcs`, par leur nom : 20 destinataires au plus, au moins un,
jamais son auteur. `inReplyTo` répond à une lettre que l'auteur a reçue ; le meneur répond à n'importe quelle lettre de
la campagne.

**Le meneur lit toutes les lettres.** `send()` prend `toldGameMasterReads`, et refuse la lettre s'il n'est pas vrai :
l'application montre à l'auteur, dans le formulaire où il écrit, que le meneur lit ce qu'il envoie.

Une campagne garde 10 000 lettres.

## Les jours de livraison

Une lettre écrite le jour 120 d'une campagne à trois jours de livraison arrive le jour 123. `advanceTo()` fait avancer
l'histoire, jamais reculer ; les lettres dues au nouveau jour arrivent. Le meneur change le jour où arrive une lettre
tant qu'elle est en chemin, par `reschedule()`, du jour que la campagne a atteint jusqu'à un an plus tard.

## Qui lit quoi

| Membre | Lit | Voit |
|---|---|---|
| Le meneur | Toutes les lettres, par `letters()`, `inTransit()`, `awaitingAnswer()` et `view()`. | Le texte clair, le jour où elle arrive vraiment, un sceau brisé. |
| L'auteur | Ses lettres, par `outbox()`. | Le texte clair et le jour où elle était attendue quand il l'a écrite, jamais si elle a été retenue ou perdue. |
| Un destinataire | Les lettres qui l'ont rejoint, par `inbox()`, dans l'ordre de leur arrivée. | Le texte chiffré tant qu'il ne l'a pas résolu, le jour où elle est arrivée, un sceau brisé. |
| Un intercepteur | La lettre qu'il a interceptée et ouverte. | Comme un destinataire. |

`open()` donne la lettre comme `view()`, et la compte lue pour un destinataire : `LetterView::$read`. Une lettre
retenue ou perdue ne rejoint jamais ses destinataires.

Un membre qui ne peut pas lire une lettre reçoit `Exception\LetterNotFound` de `view()`, `open()` et `solve()`, comme
pour une lettre qui n'existe pas, et `send()` refuse une réponse à l'une comme à l'autre par la même
`Exception\NotAllowed` ; les méthodes du meneur répondent à quiconque d'autre comme à une lettre qui n'existe pas. Un
refus ne dit jamais à un membre qu'une lettre est là. `letter()` donne n'importe quelle lettre à qui la demande : elle
sert à l'application et aux outils du meneur, jamais à répondre à la demande d'un membre.

## Les lettres qui attendent une réponse

`awaitingAnswer()` donne au meneur les lettres des correspondants qui ont rejoint un de ses personnages et auxquelles il
n'a pas répondu, dans l'ordre de leur arrivée. Une lettre a sa réponse quand le meneur envoie à son auteur une lettre
qui la nomme dans `inReplyTo`, signée de n'importe quel personnage qu'il fait parler, où que soit cette réponse en
chemin.

`leaveUnanswered()` classe une lettre « lue, sans réponse » : elle quitte la liste, `Letter::$leftUnanswered` garde ce
choix, et son auteur n'en est pas averti. Le meneur peut encore y répondre plus tard.

## Sceaux

Une lettre est scellée par défaut. Une lettre scellée ouverte en chemin arrive le sceau brisé :
`LetterView::$sealBroken` est vrai pour ses destinataires et le meneur, jamais pour son auteur. Une lettre envoyée sans
sceau ne montre rien quand elle est ouverte.

## Chiffres

Une lettre peut s'écrire dans un chiffre de jeu : `cipher` nomme l'un des `Contract\GameCipherInterface` donnés à
`InCharacterMail`, et `cipherKey` sa clé. Le service garde le texte clair et le texte chiffré. Un destinataire, ou un
intercepteur qui a ouvert la lettre, lit le texte chiffré, `LetterView::$enciphered`, jusqu'à ce que `solve()` trouve
le texte clair : lettres et chiffres sont comparés, sans tenir compte de la casse ni du reste. Le meneur et l'auteur
lisent le texte clair.

## Interception, retards et pertes

| Méthode | Fait |
|---|---|
| `intercept()` | Arrête une lettre en chemin, par la main d'un correspondant qui ne l'écrit ni ne la reçoit, ou du monde du meneur ; `opened` dit si elle a été lue. Une lettre est interceptée une fois. |
| `release()` | Laisse repartir une lettre interceptée, pour arriver un jour que choisit le meneur. |
| `reschedule()` | Retarde ou hâte une lettre en chemin. |
| `lose()` | Perd une lettre en chemin ou retenue : elle n'arrive jamais. |

L'auteur d'une lettre n'en est jamais averti : sa boîte d'envoi montre le jour où elle était attendue.
`Letter::$status`, `Letter::$interception` et `Letter::$arrivesOn` disent la vérité au meneur.
