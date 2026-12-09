# Exceptions

Every exception of the library implements `Exception\CosplayProgressExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidCosplayProgress` | `InvalidArgumentException` | A project, a step, a photo, a budget, an expense, a material, a convention or a stored form is out of its shape or its bounds. |
| `ProgressRefused` | `DomainException` | A finished project is changed, a step goes to a status it cannot reach, an identifier is given twice, an expense comes without a budget or in another currency, or more material is taken than the stash holds. |
| `UnknownItem` | `OutOfBoundsException` | A step or a material is asked by an identifier the project or the stash does not hold. |

## Messages

| Message | Cause |
|---|---|
| `Step "bow" is in-progress; only a planned step starts.` | `startStep()` on a step already started. |
| `Step "bow" is already done.` | `completeStep()` on a step done. |
| `Step "bow" is done after it started.` | `completeStep()` at an instant before the start. |
| `Step "bow" is planned; only a step done reopens.` | `reopenStep()` on a step not done. |
| `Project "aloy" already holds the step "bow".` | A step added twice. |
| `Project "aloy" holds no step "boots".` | An unknown step. |
| `Project "aloy" needs a budget, for its currency, before it spends.` | `spend()` without a budget. |
| `Project "aloy" holds expenses in CAD; its budget stays in that currency.` | A budget in another currency. |
| `Project "aloy" takes material from the stash of its owner, "u-201", not of "u-7".` | The stash of another member. |
| `The stash of "u-201" holds 1 sheet of "worbla", not 2.` | More material than the stash holds. |
| `The stash of "u-201" holds no material "thread".` | An unknown material. |
| `Project "aloy" is finished once it has steps and every one is done.` | `finish()` too early. |
| `Project "aloy" is finished; only who sees it, its reference and its contest entry change.` | A finished project changed. |
| `steps[1].status: one of planned, in-progress, done.` | A stored form out of its shape, with its place. |
