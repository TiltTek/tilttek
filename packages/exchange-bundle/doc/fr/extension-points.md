<!-- phil-dev source-sha256=f10622aeee30ade3ac7d86b8d96d17c1b8b699f784a4ee2735c03806d35c56db -->
# Points d'extension

| Service ou alias | Public | Ce que c'est |
|---|---|---|
| `Tilttek\Exchange\Reservation\Redemptions` | Oui | Réserver, confirmer, annuler, faire expirer |
| `Tilttek\Exchange\Transfer\Transfers` | Oui, quand activé | Donner des points ; le journal |
| `Tilttek\Exchange\Trade\Trades` | Oui, quand activé | Offrir, accepter, refuser, retirer, contre-offrir, faire expirer |
| `Tilttek\Exchange\ExchangeErasure` | Oui | Effacer les échanges d'un membre |
| `Tilttek\Exchange\Reward\Catalog` | Oui | Le catalogue, un `WritableCatalog` avec `catalog: doctrine` |
| `Tilttek\Exchange\Reservation\ReservationStore`, `…\Transfer\TransferLog`, `…\Trade\OfferStore`, `…\Transaction` | Oui | Les magasins et la transaction |
| `Tilttek\ExchangeBundle\Application\Contract\PointsHold` | Oui | Les points d'une récompense réservée retenus, gardés ou rendus ; `SpendingPointsHold` par défaut |
| `Tilttek\Exchange\Announcer` | Non | `DispatchingAnnouncer`, vers le répartiteur d'événements |

L'application fournit, par identifiant de service dans la configuration : les `Requirements` des conditions des
récompenses, le `MemberSince` des dates d'inscription et l'`Inventory` des objets. Un inventaire étiqueté
`tilttek_exchange.connection` avec le nom de sa connexion DBAL (nul quand il garde ses objets en mémoire) est comparé à
la connexion des échanges à la compilation du conteneur ([Une seule transaction](database.md#une-seule-transaction)).
Elle peut remplacer un alias par son
propre magasin, ou `PointsHold` par sa propre retenue de points.

Le bundle utilise les services `Points` et `Currencies` de `tilttek/points-bundle`, et le service `clock`.
