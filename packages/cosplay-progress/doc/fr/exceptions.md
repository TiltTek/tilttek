<!-- phil-dev source-sha256=21df3c4a539b8d54a3267badefb916d6a1d3db2d97f3791ae80b5b6fd1c42bd1 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\CosplayProgressExceptionInterface` : l'attraper les attrape
toutes.

| Exception | Étend | Lancée quand |
|---|---|---|
| `InvalidCosplayProgress` | `InvalidArgumentException` | Un projet, une étape, une photo, un budget, une dépense, un matériau, une convention ou une forme stockée sort de sa forme ou de ses bornes. |
| `ProgressRefused` | `DomainException` | Un projet fini est changé, une étape va vers un état qu'elle ne peut atteindre, un identifiant est donné deux fois, une dépense vient sans budget ou dans une autre devise, ou plus de matériau est pris que la réserve n'en tient. |
| `UnknownItem` | `OutOfBoundsException` | Une étape ou un matériau est demandé par un identifiant que le projet ou la réserve n'a pas. |

## Messages

| Message | Cause |
|---|---|
| `Step "bow" is in-progress; only a planned step starts.` | `startStep()` sur une étape déjà commencée. |
| `Step "bow" is already done.` | `completeStep()` sur une étape faite. |
| `Step "bow" is done after it started.` | `completeStep()` à un instant avant le début. |
| `Step "bow" is planned; only a step done reopens.` | `reopenStep()` sur une étape pas faite. |
| `Project "aloy" already holds the step "bow".` | Une étape ajoutée deux fois. |
| `Project "aloy" holds no step "boots".` | Une étape inconnue. |
| `Project "aloy" needs a budget, for its currency, before it spends.` | `spend()` sans budget. |
| `Project "aloy" holds expenses in CAD; its budget stays in that currency.` | Un budget dans une autre devise. |
| `Project "aloy" takes material from the stash of its owner, "u-201", not of "u-7".` | La réserve d'un autre membre. |
| `The stash of "u-201" holds 1 sheet of "worbla", not 2.` | Plus de matériau que la réserve n'en tient. |
| `The stash of "u-201" holds no material "thread".` | Un matériau inconnu. |
| `Project "aloy" is finished once it has steps and every one is done.` | `finish()` trop tôt. |
| `Project "aloy" is finished; only who sees it, its reference and its contest entry change.` | Un projet fini changé. |
| `steps[1].status: one of planned, in-progress, done.` | Une forme stockée hors de sa forme, avec sa place. |
