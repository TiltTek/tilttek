<!-- phil-dev source-sha256=14fe76cca695937fb520f4f435ac70f4e23bef106af2773a2e689c20f09c50c7 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\SessionPrepException` : attrapez-la pour les attraper toutes.

| Exception | Levée quand |
|---|---|
| `Exception\InvalidPreparation` | Une valeur sort de sa forme ou de ses bornes — un identifiant, une clé, un texte, une liste trop longue, une clé en double dans une liste, une version sous 0, une limite, un élément coché dans un gabarit —, une scène met en scène un personnage ou un lieu que sa préparation ne contient pas, une partie doit passer avant elle-même, ou aucune partie n'a la clé qu'un appel nomme. |
| `Exception\PreparationRefused` | Le service n'autorise pas le changement : une nouvelle préparation n'est pas un brouillon à la version 0 ou a l'identifiant d'une préparation gardée, le membre n'est pas le maître de jeu, un changement déplace une préparation dans une autre campagne, la préparation est fermée, un élément exigé n'est pas coché quand on la marque prête, une préparation est reportée dans elle-même ou dans celle d'une autre campagne, ou une scène reportée met en scène un autre personnage ou un autre lieu que celui que la préparation contient sous sa clé. |
| `Exception\PreparationNotFound` | Aucune préparation n'a l'identifiant. |
| `Exception\PreparationConflict` | La préparation a changé depuis qu'elle a été lue, ou une nouvelle a l'identifiant d'une préparation gardée : lisez-la de nouveau et refaites le changement. |

Rien n'est gardé quand la bibliothèque lève une exception. Une exception de l'observateur vient après l'écriture : le
changement est gardé, comme le dit [l'observateur](extension-points.md#lobservateur-et-ses-événements).
