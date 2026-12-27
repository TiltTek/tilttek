<!-- phil-dev source-sha256=45ae01fdf0714da505f24ca99afe4c11e199fb5581ed40dc0f6f12eb7f1c3098 -->
# Écrans

Sous le préfixe des routes. Chaque réponse est privée et jamais gardée en cache, celle d'une ludothèque publique aussi.
Un visiteur est envoyé à la connexion du pare-feu, sauf pour une ludothèque montrée à tout le monde.

| Page | Qui | Ce qu'elle fait |
|---|---|---|
| `/mine` | Les membres | Leurs exemplaires, 50 par page, tous ou ceux d'un statut. |
| `/games` | Les membres | Une recherche dans le catalogue, pour ajouter un exemplaire, souhaiter un jeu ou ouvrir sa note. |
| `/game/{game}/copy` | Les membres | Un nouvel exemplaire : ses statuts, son édition, où il est rangé et s'il peut sortir de la maison. |
| `/copy/{copy}` | Son membre | La même chose, pour un exemplaire de la ludothèque. |
| `/copy/{copy}/remove`, `/game/{game}/wish/remove`, `/game/{game}/note/remove` | Son membre | L'exemplaire, le souhait ou la note, et un bouton qui l'efface pour de bon. |
| `/mine/remove` | Les membres | Combien d'exemplaires ils ont, et un bouton qui les retire tous ; les souhaits et les notes restent. |
| `/wishes` | Les membres | Leur liste de souhaits, par niveau, puis dans leur propre ordre. |
| `/game/{game}/wish` | Les membres | Un souhait : quoi au sujet du jeu, et à quel point. |
| `/notes` | Les membres | Leurs notes. |
| `/game/{game}/note` | Les membres | Une note : une évaluation, les parties, des étiquettes et un commentaire. |
| `/sharing` | Les membres | Qui voit la ludothèque, qui voit la liste de souhaits, et si les jeux sont montrés aux soirées. |
| `/import`, `/import/report` | Les membres | Un fichier de collection, puis ce qu'il a fait. |
| `/export/copies.csv`, `/export/wishlist.csv`, `/export/notes.csv` | Les membres | Une partie de leur propre ludothèque. |
| `/member/{member}`, `/member/{member}/wishes` | Ceux à qui le membre les montre | Les jeux et la liste de souhaits d'un membre. |

## La ludothèque d'un autre membre

`ShelfAccess::opens()` est demandé d'abord, puis la visibilité que le membre a choisie. Une ludothèque qui n'existe pas,
une gardée privée et une que l'application refuse répondent la même chose : un membre reçoit une page introuvable, un
visiteur est envoyé à la connexion. Quand seule la liste de souhaits est montrée, la page de la ludothèque y mène.

Les autres lisent les jeux, les statuts, l'édition et les souhaits. Ils ne lisent jamais où une boîte est rangée, si
elle peut sortir de la maison, si elle a été importée, ni les notes. Un jeu que le catalogue cache se lit pour eux « Un
jeu qui n'est plus dans la liste », et garde son titre pour son propriétaire. Ces pages demandent aux moteurs de
recherche de ne pas les indexer.

Un membre qui ouvre sa propre page la voit comme les autres membres.

## La liste de souhaits

Elle se lit par niveau, « Il me le faut » d'abord, puis les souhaits sans niveau. Les deux boutons déplacent un souhait
d'une place dans son niveau ; pour changer de niveau, le membre le modifie. « Ajouter à ma ludothèque » ouvre un nouvel
exemplaire du jeu et laisse le souhait où il est.

## Ce que répond une page

Rien n'est retiré en un clic : le lien d'une liste ouvre une page qui montre ce qui part, et son bouton l'efface. La
page fonctionne sans JavaScript. La page qui retire tous les exemplaires garde la version de la ludothèque avec laquelle
elle a été dessinée : quand un exemplaire a été placé ou modifié depuis, rien n'est retiré, et le membre relit la page.

Un formulaire refusé est montré de nouveau avec sa raison et l'état 422. Un bouton refusé revient à sa page, qui dit
pourquoi. Un bouton dont le jeton CSRF manque ou est trop vieux reçoit l'état 403. Le formulaire d'un nouvel exemplaire
garde une clé tirée avec la page : envoyé deux fois, il ajoute un seul exemplaire.

Un changement fait pendant que la ludothèque change ailleurs est réessayé, cinq fois au plus, avant que la page le dise.
Une page qui trouve la ludothèque changée à chacune de cinq lectures répond 503, à redemander une seconde plus tard.
