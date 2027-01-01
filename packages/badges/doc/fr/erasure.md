<!-- phil-dev source-sha256=78fc67c6967e29d5ed262d999cd49d2521943d4460e3454b64a7303f95874d19 -->
# Effacement

`Badges::erase($member)` supprime tout ce que la bibliothèque garde sur le membre et renvoie une `Erasure` :

| Champ | Ce qui a été supprimé |
|---|---|
| `awards` | Ses attributions, à la main ou gagnées |
| `contributions` | Ce que son activité a apporté aux critères des badges |
| `grants` | Les consentements qu'il a donnés à d'autres applications |
| `profile` | Si un profil — les badges montrés, la vitrine, le titre — a été supprimé |

Les consentements et le profil partent en premier : un effacement interrompu ne laisse rien d'ouvert. Rappelez-le pour
finir.

Les demandes et les nominations que le membre a faites ou reçues s'effacent par `Claims::erase()`, appelée avec elle.
Une demande que le membre a examinée reste à son candidat : le relecteur devient `erased:member`, et la réponse est
gardée.

`Badges::contributions($member)` lit ce que l'effacement supprime de sa progression, pour un export.

L'activité du membre elle-même appartient à `tilttek/activity`, qui l'efface par son journal. Une attestation que
l'application a délivrée pour un badge appartient au membre : elle reste vérifiable là où il la garde.
