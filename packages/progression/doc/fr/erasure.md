<!-- phil-dev source-sha256=bc5647081f42b6e97ae843f0421b16821473fb3e40687ca51a6d28af872ff90b -->
# Effacement

`$progression->erase($member)` retire :

- les gains dont le sujet est le membre, et les gains que les gestes du membre ont apportés à un objet (l'expérience
  qu'un personnage a gagnée grâce à ses séances) ;
- les jalons qu'il a atteints, et ceux que ses gestes ont atteints pour un objet ;
- ses gestes de série, ses unités gelées et en pause, ses états et ses rappels, et les séries qu'il partage (la série
  partagée de l'autre membre prend fin avec elle).

Il retourne un `Erasure` avec les trois décomptes, les excuses dont le membre a été retiré comptées avec les séries.
Les excuses restent, elles sont celles du site, mais ne nomment plus le membre ; celle qui ne nommait que lui est
supprimée. Le journal
d'activité est effacé par `tilttek/activity` ; l'expérience d'un objet gagnée grâce aux gestes d'autres membres reste.
`tilttek/progression-bundle` enregistre cet effacement comme module de `phil/privacy-bundle`.
