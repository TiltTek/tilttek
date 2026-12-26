# Vie privée

## Ce qui est gardé

- Les membres par l'identifiant que donne votre application, jamais un nom ni une adresse : qui porte un costume, qui
  l'a inscrit, qui est juge, les notes données et les inscriptions laissées aux autres juges.
- D'une inscription : le personnage, l'œuvre, les secondes sur scène, la référence de sa musique, ce qu'elle permet de ses
  photos, si elle compte une personne mineure et si un tuteur accepte. Le bundle ne garde ni photo ni âge.
- D'un vote : l'inscription et un hachage à clé du badge. Qui a le secret et la liste des badges pourrait encore les
  rapprocher.

## Qui le lit

Tout le monde lit les personnages sur scène, jamais le nom des participants. Les juges lisent les noms des inscriptions
qu'ils notent ; l'équipe les lit tous, accords compris.

## Exportation et effacement

Avec `phil/privacy-bundle`, le module `tilttek_cosplay_contest` donne à un membre ses inscriptions, ses divisions comme
juge, les notes qu'il a données et les inscriptions qu'il a laissées aux autres.

L'effacement retire les inscriptions où il est seul, avec leur musique, et le sort des groupes, qui continuent sans lui.
Il le retire du jury, avec ses notes et les inscriptions laissées aux autres, et le classement peut donc changer ; les
prix déjà annoncés restent, et ne nomment que des inscriptions. Les votes ne nomment personne : ni l'exportation ni
l'effacement ne peuvent en trouver un.
