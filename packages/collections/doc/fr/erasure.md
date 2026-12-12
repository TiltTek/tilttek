<!-- phil-dev source-sha256=d6662ad70dcf71605e8ac3685de729876293a689a9c1ef74e0ca9b3bc8b075a7 -->
# Effacement

`MemberData::export(member)` énumère ce que les collections gardent d'un membre : ses exemplaires, les ensembles qu'il a
complétés, les paquets qu'il a ouverts avec leurs germes, les dés qu'il a choisis et les objets que son activité a fait
tomber, chacun sous forme de valeurs simples. Les objets tombés sont couverts quand `MemberData` reçoit le `LootStore`.

`erase(member)` supprime le tout et renvoie une `Erasure` avec le nombre de chaque sorte. Les exemplaires que le membre
a échangés appartiennent à d'autres membres et restent les leurs : un exemplaire se souvient de sa source, jamais des
membres par lesquels il est passé. Son activité est effacée par `tilttek/activity`, et ses offres par
`tilttek/exchange`.
