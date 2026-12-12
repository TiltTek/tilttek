<!-- phil-dev source-sha256=3e8a64c22e74c6593407b51e38459cb92363acf43984df90b02e160f7c562cf3 -->
# Points d'extension

| Point | Ce que fournit une application | Où |
|---|---|---|
| `Store\AwardStore`, `Store\ProgressStore`, `Store\ProfileStore`, `Store\GrantStore` | Le stockage des attributions, de la progression, des profils et des consentements, à la place des stockages en mémoire | [Écrire un stockage](writing-a-store.md) |
| `Measures` | Les valeurs que lisent les critères `Measure` — un solde de points, un niveau — depuis les autres paquets de l'application | [Badges et critères](criteria.md#critères) |
| `Criterion\Criterion`, `Criterion\Leaf` | Un critère qui lui est propre, construit dans le code à côté des critères fournis | [Badges et critères](criteria.md#critères) |
| `AwardObserver` | Ce qui se fait quand un membre gagne ou perd un badge : un avis, une récompense | [Attribuer](awarding.md) |
| `Contract\Team` | Qui essaie les badges en brouillon | [Archives et brouillons](archives-and-drafts.md) |
| `Contract\Holders` | Combien de membres sont actifs, et combien détiennent un badge, comptés à partir du journal et des attributions | [Rareté](rarity.md) |
| `Contract\ClaimStore` | Le stockage des demandes et des nominations, à la place de `Store\InMemoryClaimStore` | [Demandes et nominations](claims.md) |
| `Contract\Wallet` | Les points qu'un membre a gagnés et leur dépense, de `tilttek/points` | [Points et fondateurs](points-and-founders.md) |
| `Contract\Friends` | Le cercle d'amis du site | [Le côté public](public.md) |
| `Contract\Earners` | Les membres qui montrent un badge, à la place de `Store\InMemoryProfileStore` | [Le côté public](public.md) |
| `Psr\EventDispatcher\EventDispatcherInterface`, par `tilttek/sets` | Les gestionnaires qui accordent les récompenses d'un ensemble complété | [Ensembles de badges](sets.md) |
| `ShareChannel` | L'endroit où un membre partage un succès, quand il le demande | [Ce que montre un membre](showing.md) |
| `Psr\Clock\ClockInterface` | L'horloge que lisent les services : celle du système en production, une horloge fixe dans les tests | [Tests](testing.md) |

Chaque point est passé au constructeur du service qui l'utilise. Les services ne gardent aucun état propre entre deux
appels.
