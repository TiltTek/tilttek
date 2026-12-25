<!-- phil-dev source-sha256=9a0678aeca4cd00dd741b7d835f195439c30b6af530f4933214f81dfddf9351c -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PaintRecipesExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidRecipe` | Un identifiant sort de la forme de tilttek/player-knowledge ; un nom, un sujet, une instruction, un outil, un emplacement, un crédit ou une description est trop long, vide ou contient un caractère de contrôle, sauts de ligne mis à part dans une instruction ; une couleur n'est pas `#` et six chiffres hexadécimaux ; les étapes, les variantes ou une révision sortent de leurs bornes ; une étape nomme une peinture ou un mélange deux fois ; un mélange a moins de 2 peintures ou plus de 5, en nomme une deux fois, ou donne à l'une une part hors de 1 à 100 ; les deux noms d'un pot sont déjà une seule peinture ; une peinture marquée presque vide n'est pas sur l'étagère ; une recette se nomme comme sa propre origine ; une origine nomme une recette sans son auteur, ou l'inverse ; une recette est écrite déjà enregistrée, ou avec une origine ; un auteur a 1 000 recettes, une étagère 2 000 peintures, ou un membre 2 000 paires de noms. Étend `InvalidArgumentException`. | `A shelf holds 2000 paints at most.` |
| `Exception\RecipeConflict` | Un identifiant est pris ; une recette a été enregistrée entre-temps par une autre écriture. Étend `DomainException`. | `A recipe "bone" already exists.` |
| `Exception\NotAllowed` | Un membre révise, partage ou retire une recette partagée qui n'est pas la sienne. Étend `DomainException`. | `Only the author changes a recipe.` |
| `Exception\RecipeNotFound` | Aucune recette n'a l'identifiant, ou aucune que le membre peut voir. Étend `DomainException`. | `No recipe "bone".` |
