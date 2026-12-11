<!-- phil-dev source-sha256=07ccd8df1123b3bd9e26a5ac715f24144babe5a93978889257b8f0fa429f8cf1 -->
# Points d'extension

| Point | Ce que fournit une application | Où |
|---|---|---|
| `Store\AwardStore`, `Store\ProgressStore`, `Store\ProfileStore`, `Store\GrantStore` | Le stockage des attributions, de la progression, des profils et des consentements, à la place des stockages en mémoire | [Écrire un stockage](writing-a-store.md) |
| `Measures` | Les valeurs que lisent les critères `Measure` — un solde de points, un niveau — depuis les autres paquets de l'application | [Badges et critères](criteria.md#critères) |
| `Criterion\Criterion`, `Criterion\Leaf` | Un critère qui lui est propre, construit dans le code à côté des critères fournis | [Badges et critères](criteria.md#critères) |
| `AwardObserver` | Ce qui se fait quand un membre gagne ou perd un badge : un avis, une récompense | [Attribuer](awarding.md) |
| `Contract\Team` | Qui essaie les badges en brouillon | [Archives et brouillons](archives-and-drafts.md) |
| `Contract\Holders` | Combien de membres sont actifs, et combien détiennent un badge, comptés à partir du journal et des attributions | [Rareté](rarity.md) |
| `Psr\EventDispatcher\EventDispatcherInterface`, par `tilttek/sets` | Les gestionnaires qui accordent les récompenses d'un ensemble complété | [Ensembles de badges](sets.md) |
| `ShareChannel` | L'endroit où un membre partage un succès, quand il le demande | [Ce que montre un membre](showing.md) |
| `Psr\Clock\ClockInterface` | L'horloge que lisent les services : celle du système en production, une horloge fixe dans les tests | [Tests](testing.md) |

Chaque point est passé au constructeur du service qui l'utilise. Les services ne gardent aucun état propre entre deux
appels.
