<!-- phil-dev source-sha256=52dbff3e3b1cadccff1c597700d6aa128b89a306f9c85b64a5ccc2f11a8f9f21 -->
# Vie privée

## Ce qui est gardé

- Les membres par l'identifiant que donne votre application, jamais un nom ni une adresse : qui porte un costume, qui
  l'a inscrit, qui est juge, les notes données et les inscriptions laissées aux autres juges.
- D'une inscription : le personnage, l'œuvre, les secondes sur scène, la référence de sa musique, ce qu'elle permet de
  ses photos, si elle compte une personne mineure, si un tuteur accepte et si l'équipe doit encore le confirmer. Le
  bundle ne garde ni photo ni âge.
- D'un vote : l'inscription et un hachage à clé du badge. Qui a le secret et la liste des badges pourrait encore les
  rapprocher.

## Qui le lit

Tout le monde lit les personnages sur scène, jamais le nom des participants. Les juges lisent les noms des inscriptions
qu'ils notent. Ils lisent aussi « Aucune photo de cette inscription » quand aucune n'est permise, jamais pourquoi : une
inscription qui les refuse et une avec une personne mineure se lisent pareil. L'équipe les lit tous, et elle
seule lit les accords sur les photos et les personnes mineures, avec qui a fait l'inscription, dans son formulaire.

## Exportation et effacement

Avec `phil/privacy-bundle`, le module `tilttek_cosplay_contest` donne à un membre ses inscriptions, ses divisions comme
juge, les notes qu'il a données et les inscriptions qu'il a laissées aux autres. D'un groupe, les accords ne vont
qu'à qui l'a inscrit : ils peuvent concerner quelqu'un d'autre.

L'effacement retire les inscriptions où il est seul, avec leur musique, et le sort des groupes, qui continuent sans lui.
Il le retire du jury, avec ses notes et les inscriptions laissées aux autres, et le classement peut donc changer ; les
prix déjà annoncés restent, et ne nomment que des inscriptions. Les votes ne nomment personne : ni l'exportation ni
l'effacement ne peuvent en trouver un.
