<!-- phil-dev source-sha256=972b8bfe504f50c612f537fbd07f7780baab1a1c2c15fe8ee63fabcc29885580 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\DowntimeException` : attrapez-la pour les attraper toutes.

| Exception | Levée quand |
|---|---|
| `Exception\InvalidDowntime` | Une valeur sort de sa forme ou de ses bornes — un identifiant, une clé, un texte, une expression de dés, un montant, un changement, une plage, une liste trop longue ou vide, une clé ou une ressource en double, une version sous 0, une limite, les jours d'une avance —, la résolution d'une activité nomme une issue qu'elle ne déclare pas, les plages d'un jet se chevauchent ou laissent un trou, les prérequis des règles nomment ce qu'elles ne déclarent pas ou forment un cercle, les valeurs d'une entrée ne s'accordent pas avec son étape, ou les contributions d'un projet avec sa progression, ou le maître de jeu nomme une issue que l'activité n'a pas. |
| `Exception\UnknownActivity` | Les règles du système ne déclarent aucune activité de cette clé. Elle porte `system` et `activity`. |
| `Exception\RequirementsUnmet` | Le personnage ne remplit pas les prérequis de l'activité qu'il choisit. Elle les porte dans `requirements`. |
| `Exception\DowntimeRefused` | Le service n'autorise pas le changement : le membre ne joue pas le personnage et ne mène pas la campagne, ou ne la mène pas pour un appel du maître de jeu ou pour dispenser des prérequis ; une entrée a l'identifiant ; la file du personnage est pleine ; la campagne a plus d'entrées en file qu'une avance n'en lit ; le projet rejoint ou quitté n'est pas commun, est plein, a déjà le personnage au travail ou ne l'a pas, ou le personnage qui le quitte est celui pour qui il a été choisi ; ou l'entrée n'est pas à une étape d'où part le changement. |
| `Exception\EntryNotFound` | Aucune entrée n'a cet identifiant. |
| `Exception\DowntimeConflict` | Une entrée a changé depuis qu'elle a été lue, ou une nouvelle a l'identifiant d'une entrée conservée : relisez-la et refaites le changement. |

Rien n'est conservé et rien n'est annoncé quand la bibliothèque lève une exception. Une exception de l'observateur vient
après l'écriture : le changement est conservé, comme le dit
[l'observateur](extension-points.md#lobservateur-et-ses-événements).
