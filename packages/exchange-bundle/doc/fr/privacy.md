<!-- phil-dev source-sha256=1e531dfd9beb63aabd43388fc594029c78bfda2ad5a8c3f659a0193253d01cf9 -->
# Vie privée

Quand `phil/privacy-bundle` est installé, `ExchangePrivacy` répond à ses demandes d'accès et d'effacement sous le
module `tilttek_exchange`. Une personne concernée `44` est le membre `member:44`, ou du type que nomme
`privacy.member_kind`.

- **Exportation** : les réservations du membre et, quand ils sont activés, les transferts qu'il a donnés ou reçus et les
  offres qu'il a faites ou reçues, en valeurs simples ; une partie vide est omise.
- **Effacement** : les réservations sont supprimées ; les offres ouvertes sont retirées, ce qui libère leurs objets ;
  `erased:member` prend la place du membre dans les transferts et les offres qu'il avait avec d'autres membres, qui
  restent ceux de ces membres ; la ligne du membre dans `tilttek_exchange_proposer_lock`, nommée par une empreinte de sa
  référence, est supprimée. Le rapport indique `tilttek_exchange_reservation` comme supprimée et les colonnes de
  membre des transferts et des offres comme caviardées.

Les points (les dépenses des réservations, les transferts du registre) sont effacés par le module de
`tilttek/points-bundle`.
