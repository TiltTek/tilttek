<!-- phil-dev source-sha256=22934ee9509b6afd919e1b12c4028b6b9c90193b5cb2084b3579757031c7a537 -->
# Vie privée

Quand `phil/privacy-bundle` est installé, le bundle enregistre `CollectionsPrivacy`, le module `tilttek_collections`.
La personne concernée est un membre, référencé sous la sorte que nomme `privacy.member_kind` (`member` par défaut).

- **Export :** les exemplaires du membre, ses ensembles complétés, ses paquets ouverts avec leurs germes et leurs germes
  du client, ses dés choisis, et les objets que son activité a fait tomber ; rien quand il n'y en a pas.
- **Effacement :** le tout, signalé comme supprimé de `tilttek_collections_copy`, `tilttek_collections_completion`,
  `tilttek_collections_opening`, `tilttek_collections_choice` et `tilttek_collections_loot`. Les exemplaires que le
  membre a échangés appartiennent à d'autres membres et restent les leurs, sans trace de leur provenance.
