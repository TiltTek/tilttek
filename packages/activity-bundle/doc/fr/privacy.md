<!-- phil-dev source-sha256=090163db1965dec4d6d29b255b8275eb319381861a51408b0267908fc5eecc66 -->
# Vie privée

Quand `phil/privacy-bundle` est installé, `ActivityPrivacy` est enregistré comme son exportateur et son effaceur,
module `tilttek_activity`. La personne concernée est un membre : la personne `44` est la référence `member:44`, la
sorte venant de `tilttek_activity.privacy.member_kind`.

- **L'export** énumère chaque entrée des gestes du membre — position, sorte, moment de l'écriture, et l'activité : clé,
  verbe, moment, objet, quantité, contexte —, lues par lots de `batch_size`. Un membre sans activité n'exporte rien.
  L'export n'attend pas une position manquante : il contient chaque entrée validée au moment où il s'exécute. Un geste
  dont la transaction est encore ouverte n'y est pas.
- **L'effacement** supprime les entrées des gestes du membre et oublie le membre comme objet des gestes des autres
  membres, qui restent. Son rapport nomme `tilttek_activity_entry` (supprimée) et `tilttek_activity_entry.object`
  (caviardée). Il peut s'exécuter de nouveau sur un membre déjà effacé.

Ce que d'autres paquets ont dérivé de l'activité — points, badges, progression — est effacé par leurs propres
effaceurs.

Effacez d'abord le journal, puis ce qui en a été dérivé. Tant qu'un effacement n'est pas fini, ne lancez ni rattrapage
ni reconstruction : le journal rendrait les données du membre. Si c'est arrivé, effacez de nouveau le membre dans chaque
paquet.

L'effacement oublie aussi les clés d'idempotence. Un geste encore dans une file, ou gardé hors ligne par un client,
serait enregistré comme nouveau. Avant d'effacer, annulez ce qui attend pour le membre ; et vérifiez que le membre existe
encore avant d'appeler `Journal::record()`.

Un geste dont l'objet était le membre effacé reste enregistré sans lui. Renvoyé avec cet objet, il lève toujours
`IdempotencyConflict` : abandonnez le message, ne le réessayez pas.
