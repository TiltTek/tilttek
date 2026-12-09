# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Project` | The log of one costume: `start()`, `restore()`, the changes of its steps, `spend()`, `useFrom()`, `finish()`, `progress()`, `remaining()`, `daysLeft()`, `isLate()`, `isVisibleTo()`, `timeline()`, `buildPhotos()`. |
| `Step` | One step: its title, status, instants, notes and photos; `of()`, `restore()`, `start()`, `complete()`, `reopen()`. |
| `StepStatus` | Planned, in progress, done. |
| `Photo` | A photo of a step: the upload, the instant it was taken, a caption. |
| `Visibility` | Private, friends, public. |
| `Progress` | The steps done, in progress and in all; `percent()`, `isComplete()`. |
| `Budget` | The currency of a project and the amount planned, or none. |
| `Expense` | Money spent: the label, the amount, the instant, the step. |
| `Stash` | The materials of a maker: `material()`, `add()`, `restock()`, `take()`. |
| `Material` | A material: its name, its unit, the quantity left. |
| `MaterialUse` | Material put into a step: the material, the step, the quantity. |
| `Target` | The convention a costume is due for, its deadline; `daysLeft()`. |
| `ProgressCodec` | The stored forms of a project and of a stash. |
| `Exception\CosplayProgressExceptionInterface` | Every exception of the library. |
| `Exception\InvalidCosplayProgress` | A value out of its shape or its bounds. |
| `Exception\ProgressRefused` | A change the project or the stash does not take now. |
| `Exception\UnknownItem` | An unknown step or material. |
