<!-- phil-dev source-sha256=3f8d6a4ec14f18dd32aa7e70c00944b33f510291b47367dd5404e88fa5f48b91 -->
# Vie privée

Quand `phil/privacy-bundle` est installé, le bundle enregistre `CollectionsPrivacy`, le module `tilttek_collections`.
La personne concernée est un membre, référencé sous la sorte que nomme `privacy.member_kind` (`member` par défaut).

- **Export :** les exemplaires du membre, les clés qui lui en ont donné un, ses ensembles complétés, ses paquets ouverts
  avec leurs germes et leurs germes du client, ses dés choisis, et les objets que son activité a fait tomber ; rien
  quand il n'y en a pas.
- **Effacement :** le tout, signalé comme supprimé de `tilttek_collections_copy`, `tilttek_collections_claim`,
  `tilttek_collections_completion`,
  `tilttek_collections_opening`, `tilttek_collections_choice` et `tilttek_collections_loot`. Les exemplaires que le
  membre a échangés appartiennent à d'autres membres et restent les leurs, sans trace de leur provenance : la clé sous
  laquelle chacun a été donné est gardée à part, jamais exportée au nouveau propriétaire, et effacée avec le premier.
