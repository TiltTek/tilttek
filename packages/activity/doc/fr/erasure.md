<!-- phil-dev source-sha256=8c8c322cc5ea34ba94c9ca4b0e61c9d30cd85ca301fa68c7e4fdf26ccf5ca5fd -->
# Effacement

```php
$erasure = $journal->erase(ResourceReference::of('member', '44'));
$erasure->deleted;   // entries of the member's own gestures, recorded or cancelled
$erasure->detached;  // entries of other members' gestures whose object was this member
```

Effacer un membre supprime toutes les entrées de ses gestes et l'oublie comme **objet** des gestes des autres membres
— un remerciement qui lui a été adressé, un duel livré contre lui — : ces entrées restent, sans objet, car elles sont
l'activité des autres membres et leurs récompenses en découlent.

Ce qu'un paquet a dérivé de l'activité du membre — points, badges, progression — est effacé par ce paquet ; le journal
ne répond que de lui-même. Les positions ne sont jamais redonnées après un effacement : le point de reprise d'une
projection reste donc valide.

Effacez d'abord le journal, puis ce qui en a été dérivé. Tant qu'un effacement n'est pas fini, ne lancez ni rattrapage
ni reconstruction : le journal rendrait les données du membre. Si c'est arrivé, effacez de nouveau le membre dans chaque
paquet.

L'effacement oublie aussi les clés d'idempotence. Un geste encore dans une file, ou gardé hors ligne par un client,
serait enregistré comme nouveau. Avant d'effacer, annulez ce qui attend pour le membre ; et vérifiez que le membre existe
encore avant d'appeler `Journal::record()`.

Un geste dont l'objet était le membre effacé reste enregistré sans lui. Renvoyé avec cet objet, il lève toujours
`IdempotencyConflict` : abandonnez le message, ne le réessayez pas.

`tilttek/activity-bundle` répond aux demandes d'export et d'effacement de `phil/privacy-bundle` avec cette méthode.
