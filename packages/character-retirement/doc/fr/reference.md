<!-- phil-dev source-sha256=ff93e1478d23cf32bdb05a3852f3b9b7137119303bb2c79baa9d10b934da1f9d -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Fins

| Type | Rôle |
|---|---|
| `CharacterEndings` | Le service : terminer, lire, fin ouverte, historique, cause, épitaphe, partager, ramener, retirer, oublier une fiche ou un propriétaire, le mémorial et son nombre. |
| `Ending` | La fin de l'histoire d'un personnage dans une campagne : son sort, sa date, sa session, sa cause, son épitaphe, sa visibilité, sa fiche figée, son retour et sa version. |
| `Fate` | Retraite, mort ou perte. |
| `FrozenSheet` | Une fiche telle qu'elle était à sa fin, écrite en valeurs simples et relue vérifiée. |
| `Visibility` | Privée, campagne ou publique. |
| `Viewer` | Qui lit un mémorial : le maître de jeu, un membre, une personne extérieure. |
| `Change` | Ce qu'un changement d'une fin a changé : cause, épitaphe ou visibilité. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\EndingStoreInterface` | Garde les fins à une version, une seule ouverte par fiche. |
| `Contract\EndingObserverInterface` | Informé des événements des fins. |
| `Store\InMemoryEndingStore` | Les fins en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\EndingEventInterface` | Un fait d'une fin, par identifiants seulement. |
| `Event\CharacterEnded` | L'histoire d'un personnage s'est terminée. |
| `Event\EndingChanged` | Sa cause, son épitaphe ou sa visibilité a changé. |
| `Event\CharacterReturned` | Le personnage est revenu. |
| `Event\EndingRemoved` | Une fin a été effacée. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\CharacterRetirementExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidEnding` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\EndingRefused` | Un appel non permis dans l'état des choses. |
| `Exception\EndingNotFound` | Aucune fin n'a cet identifiant. |
| `Exception\EndingConflict` | Ce qui est gardé a changé depuis sa lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme d'un identifiant. Interne. |
| `Internal\Text` | La forme des noms, des clés, des causes, des épitaphes et des textes de champ. Interne. |
