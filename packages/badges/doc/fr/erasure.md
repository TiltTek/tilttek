<!-- phil-dev source-sha256=131c182a9be9db56e4848404dfd803b7da05f1ae005266061b3269c27436de83 -->
# Effacement

`Badges::erase($member)` supprime tout ce que la bibliothèque garde sur le membre et renvoie une `Erasure` :

| Champ | Ce qui a été supprimé |
|---|---|
| `awards` | Ses attributions, à la main ou gagnées |
| `contributions` | Ce que son activité a apporté aux critères des badges |
| `grants` | Les consentements qu'il a donnés à d'autres applications |
| `profile` | Si un profil — les badges montrés, la vitrine, le titre — a été supprimé |

Les demandes et les nominations que le membre a faites ou reçues s'effacent par `Claims::erase()`, appelée avec elle.

L'activité du membre elle-même appartient à `tilttek/activity`, qui l'efface par son journal. Une attestation que
l'application a délivrée pour un badge appartient au membre : elle reste vérifiable là où il la garde.
