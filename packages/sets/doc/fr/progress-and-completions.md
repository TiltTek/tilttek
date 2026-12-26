<!-- phil-dev source-sha256=9c80f025e13a6ceffcea221a08697411c63ee403d40a7782489f991b608ff618 -->
# Progression et complétions

## Possessions

`Holdings` est ce qu'un détenteur possède, tel que l'application le lit dans son propre stockage :
`Holdings::of($identifiers)` possède chacun au niveau 1, `Holdings::withLevels(['d4' => 2, 'd6' => 1])` au niveau
donné, 0 signifiant non possédé. Les membres qui ne sont pas dans l'ensemble sont ignorés. Les possessions contiennent
au plus 100 000 membres, chacun à un niveau d'au plus 1 000.

## L'évaluation

`SetDefinition::evaluate($holdings)` mesure un ensemble par rapport à des possessions sans rien enregistrer :

| De `Evaluation` | Donne |
|---|---|
| `$owned`, `$missing` | Les membres possédés et manquants, dans l'ordre de l'ensemble |
| `$retiredOwned` | Les [membres retirés](defining-sets.md#membres-retirés) possédés, pour les montrer : ils ne comptent dans aucun des chiffres ci-dessous |
| `total()`, `ownedCount()` | *12 sur 20* |
| `percent()` | La part possédée, arrondie à l'inférieur : 100 seulement quand l'ensemble est complet |
| `isComplete()` | Chaque membre que l'ensemble exige possédé, à n'importe quel niveau |
| `$tiersReached`, `hasReached($code)`, `nextTier()` | Les paliers atteints, dans l'ordre, et le premier palier non atteint |

## Enregistrement

`Sets::progress($set, $holder, $holdings)` donne un `Progress` et n'enregistre rien. `Sets::record()` donne la même
chose, après avoir enregistré chaque complétion atteinte pour la première fois — celle de l'ensemble, puis ses paliers
dans leur ordre — et réparti, pour chaque complétion du détenteur dans l'ensemble qui n'est pas encore remise :

- `Event\SetCompleted`, avec le `Completion` et les récompenses de l'ensemble ;
- `Event\TierReached`, avec le `Completion` du palier et ses récompenses.

Un `Completion` contient l'ensemble, le détenteur, le palier ou null pour l'ensemble lui-même, la version de l'ensemble
sous laquelle elle a été obtenue, et son moment en UTC. Le stockage en garde une par ensemble, palier et détenteur :
une complétion est donc annoncée une seule fois, et un détenteur qui échange un membre puis le récupère n'est informé
de rien de plus. L'application appelle `record()` quand les possessions d'un détenteur changent — un badge obtenu, un
objet reçu —, et accorde les récompenses quand elle entend les événements.

## Remise

Le stockage garde, à côté de chaque complétion, si son événement a été **remis**. Une complétion est ajoutée non remise,
et marquée remise une fois son événement réparti sans exception :

- Quand un gestionnaire lève une exception, sa complétion reste non remise ; les autres complétions sont annoncées
  quand même, et la première exception est levée de nouveau une fois qu'elles le sont.
- Le `record()` suivant pour ce détenteur et cet ensemble annonce chaque complétion de l'ensemble encore non remise,
  avec les récompenses de la version sous laquelle elle a été obtenue, même quand il n'enregistre rien de nouveau.
- `Sets::deliver($holder)` annonce chaque complétion non remise du détenteur, dans tous les ensembles, et retourne
  combien ont été remises : l'application l'appelle pour reprendre sans attendre que les possessions changent, depuis
  une nouvelle tentative ou la prochaine visite du détenteur.
- `Sets::deliverPending($limit)` fait de même pour les détenteurs qui ont des complétions non remises, au plus `$limit`
  d'entre eux, de 1 à 10 000, celui qui attend depuis le plus longtemps d'abord, et retourne combien de complétions ont
  été remises : une commande ou une tâche planifiée l'appelle sans savoir quels détenteurs attendent. Le stockage de
  complétions implémente aussi `Contract\PendingDeliveries`, qui liste ces détenteurs ; sinon l'appel lève
  `UnsupportedStore`.

`deliverPending()` ne laisse pas un détenteur retenir les autres : quand un gestionnaire lève une exception pour un
détenteur, les détenteurs suivants sont informés quand même, et l'exécution se termine par une `DeliveryFailed` qui
porte combien de complétions ont été remises, combien de détenteurs ont échoué sur combien ont été informés, et, comme
exception précédente, la première exception qu'un gestionnaire a levée.

Un détenteur dont la remise a échoué est repoussé par le `DeliveryBackoff` donné à `Sets` : les exécutions suivantes le
passent jusqu'à la fin de son délai, et les détenteurs derrière lui sont informés à sa place. Le délai est d'une minute
après un premier échec, doublé après chaque échec qui suit, et jamais au-delà d'un jour ; une remise réussie oublie les
échecs. À partir du troisième échec de suite, chaque échec est aussi annoncé par un événement
`Event\DeliveryKeepsFailing`, qui porte le détenteur, les échecs, le moment de la prochaine tentative et ce que le
gestionnaire a levé, pour que l'application le journalise ou prévienne quelqu'un ; un écouteur de cet événement qui lève
une exception n'arrête pas l'exécution.

```php
use Tilttek\Sets\DeliveryBackoff;

new Sets($definitions, $completions, $clock, $dispatcher, new DeliveryBackoff(
    firstDelay: 30,       // seconds after a first failure
    longestDelay: 3_600,  // never longer
    reportAfter: 5,       // DeliveryKeepsFailing from the fifth failure in a row
));
```

`record()` et `deliver()` informent un détenteur tout de suite, repoussé ou non. Voir
[Reprendre les remises](installation.md#reprendre-les-remises).

Une complétion est donc annoncée **au moins une fois**, pas exactement une fois : un gestionnaire qui a accordé les
récompenses puis a échoué l'annonce deux fois, tout comme deux processus qui remettent la même complétion au même
moment — la planification et un `record()`, deux *workers* —, sauf si le stockage de complétions implémente
`Contract\DeliveryClaims`. Avec lui, chaque processus réserve une complétion avant d'en distribuer l'événement, pour
`Sets::CLAIM_SECONDS` (cinq minutes) : seul celui dont la réservation aboutit l'annonce, l'autre la passe, et un
gestionnaire qui lève une exception rend la réservation. Un processus arrêté pendant qu'il annonçait une complétion la
laisse à l'exécution suivante une fois la réservation terminée.
**Les gestionnaires sont idempotents** : ils accordent les récompenses d'une complétion une seule fois, selon
`Completion::key()` — l'ensemble, le palier et le détenteur —, par exemple sous une clé unique du stockage de
l'application. Sans répartiteur, une complétion est marquée remise dès qu'elle est enregistrée.

| De `Progress` | Donne |
|---|---|
| `$evaluation` | L'évaluation par rapport à la dernière version |
| `$completions`, `$recorded` | Chaque complétion du détenteur dans l'ensemble, et celles que cet appel a écrites |
| `completion()`, `completedOnce()` | La complétion de l'ensemble lui-même, sous n'importe quelle version |
| `isComplete()` | Chaque membre que la dernière version exige possédé en ce moment |
| `completedUnderEarlierVersion()` | Complété une fois, sous une version antérieure, et non complet sous la dernière |
| `tierReachedOnce($code)` | Le palier atteint une fois, sous n'importe quelle version |

## Versions et complétions

Une complétion n'est jamais reprise : quand un ensemble gagne des membres dans une nouvelle version, un détenteur qui
a complété la version antérieure garde sa complétion et n'est pas informé de nouveau quand il complète la nouvelle.
`completedUnderEarlierVersion()` permet à l'application d'afficher côte à côte la complétion et les nouveaux membres.

## Détenteurs

Un détenteur est un `Phil\Resource\ResourceReference` que donne l'application — `member:1042`, `team:7` —, un
identifiant stable : un identifiant contenant `@`, brut ou encodé en pourcentage, est refusé, de sorte qu'une adresse
courriel ne devienne jamais la clé d'une complétion.

## Effacement

`Sets::eraseHolder($holder)` supprime toutes les complétions d'un détenteur, pour l'effacement d'un membre, et retourne
combien. Les possessions vivent dans les stockages de l'application, qui les efface.

## Concurrence

Deux processus qui enregistrent la même complétion au même moment appellent tous deux `CompletionStore::add()` ; le
stockage en ajoute une et retourne faux à l'autre. Les deux peuvent quand même la remettre tant qu'elle n'est pas
remise, et c'est pourquoi les gestionnaires sont idempotents. Un stockage en base de données obtient ce
résultat par une clé unique sur l'ensemble, le palier et le détenteur.
