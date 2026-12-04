<!-- phil-dev source-sha256=2570fa07ece8284045436115f413d49f23a808ddb9a0270eb65b2e7c1f30a7fe -->
<!-- phil-dev source-sha256=0 -->
# Exceptions

Toute exception de la bibliothèque implémente `Exception\CampaignWikiExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidWiki` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, un nom, un texte, deux noms d'une page qui se lisent pareil, deux blocs du même identifiant, plus de 16 autres noms, 200 blocs ou 200 mentions, une version négative, un texte qui n'est pas en UTF-8. |
| `Exception\WikiRefused` | `DomainException` | Un appel bien formé mais non permis : un nom qu'une autre page de la campagne porte, un secret qui n'est pas un de la campagne, une campagne de 10 000 pages, une page de 1 000 apparitions. |
| `Exception\PageNotFound` | `RuntimeException` | Aucune page n'a l'identifiant ; ou, pour un lecteur, la page appartient à une autre campagne ou se cache derrière un secret que le lecteur ne connaît pas. |
| `Exception\WikiConflict` | `RuntimeException` | La page a changé depuis la version sur laquelle le changement a été fait, ou le magasin a refusé un nom qu'une autre requête a donné entretemps : rien n'est conservé, et le changement est refait sur la page lue de nouveau. |

Les messages nomment des identifiants et des noms, jamais le texte d'un bloc. Une `PageNotFound` levée pour un lecteur se
lit de la même façon que la page soit absente ou secrète.
