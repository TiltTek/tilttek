# Reference

| Type | Role |
|---|---|
| `TilttekAccessibleDiceBundle` | The bundle: its configuration and its services |
| `Application\AccessibleDice` | The dice offered and the expression of a choice |
| `Application\DieChoice` | A die offered: its name, its notation, its label and its faces |
| `Application\FaceDescriber` | The descriptions of the faces of the custom dice, and their labels |
| `Application\FaceDescription` | A face in words: its label, its description, its shape and its value |
| `Application\RollAnnouncer` | A roll in the sentence a screen reader announces, or on one line with its modifier and signed total |
| `Application\Words` | The words, through the translator or in English |
| `Application\Politeness` | `polite` or `assertive` |
| `Application\Exception\InvalidChoice` | A choice the form does not offer |
| `Infrastructure\Twig\AccessibleDiceExtension` | `accessible_dice()`, `accessible_dice_announcement()`, `accessible_dice_line()` and `accessible_dice_faces()` |
| `Infrastructure\DependencyInjection\AccessibleDiceServices` | Registers the services |

| Service | Public |
|---|---|
| `Tilttek\AccessibleDiceBundle\Application\Words` | no |
| `Tilttek\AccessibleDiceBundle\Application\FaceDescriber` | yes |
| `Tilttek\AccessibleDiceBundle\Application\RollAnnouncer` | yes |
| `Tilttek\AccessibleDiceBundle\Application\AccessibleDice` | yes |
| `Tilttek\AccessibleDiceBundle\Infrastructure\Twig\AccessibleDiceExtension` | yes, with Twig |

| Assets | What they are |
|---|---|
| `assets/src/dice_controller.js` | The controller `tilttek--accessible-dice-bundle--dice` |
| `assets/src/lib/dice.js` | The expression of a choice and the sentences of the rolls |
| `assets/src/lib/announcer.js` | The queue of the announcements |
| `assets/styles/accessible-dice.css` | The stylesheet: the targets, the focus, the shapes and the motion |
