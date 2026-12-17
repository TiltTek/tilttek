<!-- phil-dev source-sha256=60a5fe056e102ff175a129cb6d563d9f7e28351903ba9ac7c3f4688f0d2603ee -->
# Vie privée

Quand `phil/privacy-bundle` est installé, `ProgressionPrivacy` est enregistré comme exportateur et comme effaceur sous
le module `tilttek_progression`. La personne concernée est un membre, référencé sous `privacy.member_kind` (`member`).

**L'exportation** énumère les gains du membre et ceux que ses gestes ont apportés à un objet — un personnage — (piste,
règle, sujet, membre, activité, montant, moment, saison), les jalons qu'il a atteints et ceux que ses gestes ont
atteints pour un objet, ses séries qui ont déjà compté au moins une unité (les séries en cours et meilleure), les jours
qu'il a mis en pause, les heures de ses rappels, les excuses qui le nomment (la clé, le début, la fin, les séries, jamais
les autres membres nommés), et les séries qu'il partage (la clé, la série, s'il a invité ou a été invité, quand elle a
été proposée et acceptée, les séries) : ce que l'effacement supprime. L'autre membre d'une série partagée est masqué,
`with` valant `ProgressionPrivacy::MASKED` (`[masked]`) : sa référence est sa propre donnée, à lui de la demander. Elle
est vide quand il n'y en a aucun.

**L'effacement** supprime les gains du membre et ceux que ses gestes ont apportés à un objet, ses jalons, ainsi que ses
gestes de série, ses unités gelées et en pause, ses états et ses rappels, et les séries qu'il partage, qui prennent fin
aussi pour l'autre membre, et le retire des excuses qui le nomment (une excuse qui ne nommait que lui est supprimée) ; le
rapport indique ces neuf tables comme supprimées. Les excuses de tous les membres sont celles du site et restent. Son journal
d'activité est effacé par le module propre à `tilttek/activity-bundle`.
