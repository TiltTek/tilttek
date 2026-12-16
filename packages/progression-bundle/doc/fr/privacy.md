<!-- phil-dev source-sha256=1e21112aadb492013aa3b8aa66c7995170fd3201ded66bf39642e60d0a9bdd58 -->
# Vie privée

Quand `phil/privacy-bundle` est installé, `ProgressionPrivacy` est enregistré comme exportateur et comme effaceur sous
le module `tilttek_progression`. La personne concernée est un membre, référencé sous `privacy.member_kind` (`member`).

**L'exportation** énumère les gains du membre et ceux que ses gestes ont apportés à un objet — un personnage — (piste,
règle, sujet, membre, activité, montant, moment, saison), les jalons qu'il a atteints et ceux que ses gestes ont
atteints pour un objet, ses séries qui ont déjà compté au moins une unité (les séries en cours et meilleure), les jours
qu'il a mis en pause, les heures de ses rappels, et les séries qu'il partage (la clé, la série, l'autre membre, quand
elle a été proposée et acceptée, les séries) : ce que l'effacement supprime. Elle est vide quand il n'y en a aucun.

**L'effacement** supprime les gains du membre et ceux que ses gestes ont apportés à un objet, ses jalons, ainsi que ses
gestes de série, ses unités gelées et en pause, ses états et ses rappels, et les séries qu'il partage, qui prennent fin
aussi pour l'autre membre ; le rapport indique ces huit tables comme supprimées. Les excuses sont celles du site et
restent. Son journal
d'activité est effacé par le module propre à `tilttek/activity-bundle`.
