<!-- phil-dev source-sha256=87dd959341bc4363f9ba1ddbf0e481402bfd2bd14fba0bd550df122567998d8b -->
# Écrire un stockage

La bibliothèque garde son état derrière six interfaces. Les implémentations en mémoire servent aux tests et aux
essais, et `tilttek/collections-bundle` fournit celles sur Doctrine DBAL.

| Interface | Garde | Doit |
|---|---|---|
| `Store\CopyStore` | Les exemplaires, par identifiant | Écrire un exemplaire une seule fois, même quand deux processus l'écrivent ; réattribuer un exemplaire seulement à partir du propriétaire nommé, en le marquant déplacé ; reprendre un exemplaire seulement à son membre et s'il n'a jamais été déplacé ; oublier les exemplaires d'une source à partir d'un moment, sauf ceux déplacés ; consommer un exemplaire seulement chez son propriétaire, déplacé ou non ; garder si un exemplaire est brillant |
| `Store\CompletionStore` | Les ensembles complétés | Écrire un ensemble une seule fois par membre, et son ensemble brillant une fois à part |
| `Pack\OpeningStore` | Les paquets ouverts, par clé | Écrire une ouverture une seule fois par clé, la vérification et l'écriture en une seule étape atomique ; enregistrer les exemplaires d'une ouverture ajoutée sans eux |
| `Dice\ChoiceStore` | Les dés choisis | Garder un seul choix par membre et par nombre de faces |
| `Daily\DailyStore` | Le calendrier, par jour | Garder un seul choix d'objet par jour ; lire dans l'ordre les choix entre deux jours |
| `Loot\LootStore` | Les objets tombés, par activité | Écrire un objet tombé une seule fois par activité, même quand deux processus l'écrivent ; compter les objets tombés d'un membre un jour donné ; oublier les objets tombés à partir d'un moment |

Chaque liste est renvoyée dans un ordre stable : les exemplaires par moment puis par identifiant, les complétions et les
ouvertures par moment, les choix de dés par nombre de faces, les choix d'objets par jour, les objets tombés par moment
puis par activité.

Les tests de la bibliothèque contiennent un cas de test abstrait par contrat — `CopyStoreTestCase`,
`CompletionStoreTestCase`, `OpeningStoreTestCase`, `ChoiceStoreTestCase`, `DailyStoreTestCase`, `LootStoreTestCase` — :
étendez-le avec une méthode qui renvoie un stockage neuf, et votre stockage passe les mêmes vérifications que celui de
la bibliothèque.
