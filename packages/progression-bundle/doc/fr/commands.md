<!-- phil-dev source-sha256=9d14c925ff0b76dced719b3e0e9ee9e046aa150f150ac57f84e658f926a27bfa -->
# Commandes

| Commande | Fait |
|---|---|
| `tilttek:progression:sweep` | Trouve les séries brisées depuis les derniers gestes des membres, séries partagées comprises, et transmet `StreakBroken` ou `SharedStreakBroken` pour chacune, une fois : `3 streaks broke.` |
| `tilttek:progression:show <subject>` | Montre où en est un membre (ou un personnage) sur chaque piste (saison, niveau, expérience, niveau suivant, total de toujours) et dans chaque série |
| `tilttek:progression:remind` | Transmet `StreakInDanger` pour chaque membre dont l'heure du rappel est venue et dont la journée attend encore son geste, une fois par jour : `2 members were reminded.` |
| `tilttek:progression:excuse <key> <from> <until> [--streak=…] [--member=…]` | Excuse une panne ou une fermeture, les moments en UTC sauf s'ils nomment leur fuseau horaire, pour les séries nommées (toutes quand aucune ne l'est) et les membres nommés, comme `--member=member:42` (tous quand aucun ne l'est) ; `--lift` retire l'excuse de la clé ; sans argument, énumère les excuses, avec le nombre de membres que nomme chacune |

Lancez le balayage et les rappels une fois par heure à partir du planificateur : les journées des membres se terminent à
des heures différentes. Un sujet qui n'est pas une référence `kind:identifier` échoue avec une erreur.
