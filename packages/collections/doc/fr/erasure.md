<!-- phil-dev source-sha256=b5a867eadb6f01ad84c601235dc1a8f6cb55e70a4072ef92a62e08e8268b2266 -->
# Effacement

`MemberData::export(member)` énumère ce que les collections gardent d'un membre : ses exemplaires, les clés qui lui en
ont donné un, les ensembles qu'il a complétés, les paquets qu'il a ouverts avec leurs germes, les dés qu'il a choisis et
les objets que son activité a fait tomber, chacun sous forme de valeurs simples. Les objets tombés sont couverts quand
`MemberData` reçoit le `LootStore`.

`erase(member)` supprime le tout et renvoie une `Erasure` avec le nombre de chaque sorte. Les exemplaires que le membre
a échangés appartiennent à d'autres membres et restent les leurs : un exemplaire se souvient de sa source, jamais des
membres par lesquels il est passé ni de la clé sous laquelle il a été donné. Cette clé, qui peut nommer le membre ou
dériver de lui, n'est exportée que pour lui et est effacée avec lui ; une fois effacée, elle peut donner de nouveau un
exemplaire. Son activité est effacée par `tilttek/activity`, et ses offres par
`tilttek/exchange`.
