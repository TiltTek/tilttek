<!-- phil-dev source-sha256=e07eac2f50862991c936a66894aa89f7eab048f94cd19ab4ce2c10f323d4fa22 -->
# Effacement

`$progression->erase($member)` retire :

- les gains dont le sujet est le membre, et les gains que les gestes du membre ont apportés à un objet (l'expérience
  qu'un personnage a gagnée grâce à ses séances) ;
- les jalons qu'il a atteints, et ceux que ses gestes ont atteints pour un objet ;
- ses gestes de série, ses unités gelées et en pause, ses états et ses rappels, et les séries qu'il partage (la série
  partagée de l'autre membre prend fin avec elle).

Il retourne un `Erasure` avec les trois décomptes. Les excuses restent : elles sont celles du site. Le journal
d'activité est effacé par `tilttek/activity` ; l'expérience d'un objet gagnée grâce aux gestes d'autres membres reste.
`tilttek/progression-bundle` enregistre cet effacement comme module de `phil/privacy-bundle`.
