<!-- phil-dev source-sha256=6f3fbcf8c8040828ad3facc1c3251557f799f36f7ca175b0a8ed60fba0bd1ede -->
# Stockage

`Contract\JobStoreInterface` garde un `Job` par clé :

| Méthode | Fait |
|---|---|
| `find($key)` | La fabrication sous la clé, ou null. |
| `save($job)` | Enregistre la fabrication par-dessus la version d'où elle vient, une de moins que la sienne ; une nouvelle fabrication est à la version 1. Lève `JobConflict` quand la version stockée en est une autre. |
| `running($holder)` | Les fabrications d'un détenteur encore en cours, la plus tôt prête d'abord. |

Un magasin en base de données compare la version dans son `UPDATE … WHERE version = ?` et insère la version 1 sous une
clé unique. Un index sur le détenteur et l'état sert `running()`.

## La forme stockée

`Job::toArray()` écrit chaque valeur : la clé, le détenteur en `type:identifiant`, la recette, les répétitions, l'état
(`running`, `finished`, `interrupted`), les objets consommés, tenus, rendus et produits, les dates `started_at`,
`ready_at` et `ended_at` en RFC 3339 avec microsecondes, l'évolution et la version. `Job::fromArray()` la relit et
refuse toute autre clé, tout autre type ou toute date qui ne se relit pas au même texte.

## Ce qui est gardé, et où

Le magasin des fabrications garde les fabrications ; l'inventaire garde les objets et ses propres fabrications sous
`<clé>/craft`, `<clé>/start` et `<clé>/finish`. Aucun ne garde le nom d'un joueur : le détenteur est une référence que
l'application résout. Oublier un détenteur, c'est oublier ses fabrications dans les deux.
