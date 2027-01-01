<!-- phil-dev source-sha256=5f8d6110b14f9cd2295c4260e31fa242a1ed1a43dfb55a3d454f341fa201f73b -->
# Commandes

| Commande | Ce qu'elle fait |
|---|---|
| `tilttek:badges:award member:44 organiser --reason="Ran the convention"` | Attribue un badge à la main ; un badge qui n'est pas répétable et qui est déjà détenu n'est pas attribué de nouveau |
| `tilttek:badges:revoke member:44 organiser` | Retire les attributions du badge faites à la main |
| `tilttek:badges:list member:44` | Énumère l'état du membre pour chaque badge : attributions et progression ; les badges cachés non gagnés sont omis |
| `tilttek:badges:scan-url met-2027` | Affiche l'adresse à mettre dans le code QR d'un badge, quand les [codes](scan-codes.md) sont activés |

Une référence de membre ou un code de badge invalide termine la commande sur une erreur et un code de sortie non nul.
