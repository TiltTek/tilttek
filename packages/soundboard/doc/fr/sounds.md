<!-- phil-dev source-sha256=03b8cba7026a1a2ae43e9e33954fe04291b6bd79828976e8d062ed21e3dd3683 -->
# Sons

Chaque son que la bibliothèque manipule désigne son audio par une source : la référence de l'application au fichier,
un chemin ou un identifiant, de 1 à 255 caractères sur une ligne. La bibliothèque ne l'ouvre jamais.

## La planche

Un `Effect` est un son court joué à la demande. Sa clé, de 1 à 64 lettres minuscules, chiffres et traits d'union
intérieurs, le nomme sur la planche ; son nom, de 1 à 80 caractères, est ce que la table voit. Sa durée et sa taille
sont celles que l'application a mesurées au téléversement du fichier. Il a un `Volume`, un émoji facultatif d'un seul
caractère visible, et peut être masqué : `nameShownTo(false)` donne alors `null`, pour que les joueurs entendent le son
sans apprendre ce qui arrive.

Une `Board` garde jusqu'à 100 effets, chacun vérifié contre ses `EffectLimits` : 5 200 millisecondes et
524 288 octets par défaut, les bornes de Discord. Sa `PlayPolicy` nomme le meneur, qui peut toujours jouer, puis
laisse faire tous les joueurs ou seulement ceux nommés. `play()` vérifie le joueur avant la clé, pour qu'un joueur que
la planche ne laisse pas faire n'apprenne rien de ses sons. Chaque changement, `with()`, `without()` ou
`withPolicy()`, donne une nouvelle planche.

## Les ambiances

Une `Ambience` est une boucle, avec son propre volume, et jusqu'à 20 `Layer`. Une couche attend un intervalle tiré
entre son minimum et son maximum, de 1 à 3 600 secondes, joue, puis attend de nouveau.

`AmbienceScheduler::plan()` donne les `Cue` d'un tronçon de la scène, de sa première seconde, incluse, à sa
dernière, exclue, sur au plus un jour : chaque repère est une couche et la seconde où elle commence, triés par seconde
puis par l'ordre des couches. Le planificateur reçoit un `Random\Randomizer` : un moteur à graine rejoue la même
scène, pour un test ou un enregistrement. L'application planifie un tronçon d'avance et planifie de nouveau avant
qu'il s'épuise.

## Les listes de lecture

Une `Playlist` garde jusqu'à 200 `Track`, chacune avec un volume, un fondu d'entrée et un fondu de sortie de 0 à
30 000 millisecondes, et un nom masquable comme celui d'un effet. Son `PlaybackMode` décide de ce que donne
`pass()`, un passage de la liste en groupes de pistes qui commencent ensemble :

| Mode | Un passage |
|---|---|
| `Sequential` | Chaque piste seule, dans l'ordre donné. |
| `Shuffle` | Chaque piste seule, dans un ordre tiré par le générateur aléatoire donné. |
| `Simultaneous` | Toutes les pistes à la fois. |
| `OnDemand` | Rien : le meneur lance chaque piste. |

## Les volumes

Un `Volume` est un pour cent entier, de 0 à 100 : jamais au-dessus de l'enregistrement. `through()` entend un volume
à travers un autre, arrondi vers le bas : 50 % à travers 50 % donne 25 %.

Un `Mixer` est le choix d'un auditeur : un volume général et un volume par `Channel`, musique, ambiance et effets.
`level()` donne ce qu'il entend d'un son joué à un volume sur un canal : le son à travers le canal, puis à travers le
volume général. Chaque joueur garde son propre mélangeur ; les choix du meneur ne le changent jamais.
