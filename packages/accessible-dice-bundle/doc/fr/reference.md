<!-- phil-dev source-sha256=427ce8ee8ac101a7d920f53f24229a7ad21a890e74650b590e8359d887f8ca59 -->
# Référence

| Type | Rôle |
|---|---|
| `TilttekAccessibleDiceBundle` | Le bundle : sa configuration et ses services |
| `Application\AccessibleDice` | Les dés offerts et l'expression d'un choix |
| `Application\DieChoice` | Un dé offert : son nom, sa notation, son libellé et ses faces |
| `Application\FaceDescriber` | Les descriptions des faces des dés personnalisés, et leurs libellés |
| `Application\FaceDescription` | Une face en mots : son libellé, sa description, sa forme et sa valeur |
| `Application\RollAnnouncer` | Un jet dans la phrase qu'un lecteur d'écran annonce, ou sur une ligne avec son modificateur et son total signé |
| `Application\Words` | Les mots, par le traducteur ou en anglais |
| `Application\Politeness` | `polite` ou `assertive` |
| `Application\Exception\InvalidChoice` | Un choix que le formulaire n'offre pas |
| `Infrastructure\Twig\AccessibleDiceExtension` | `accessible_dice()`, `accessible_dice_announcement()`, `accessible_dice_line()` et `accessible_dice_faces()` |
| `Infrastructure\DependencyInjection\AccessibleDiceServices` | Enregistre les services |

| Service | Public |
|---|---|
| `Tilttek\AccessibleDiceBundle\Application\Words` | non |
| `Tilttek\AccessibleDiceBundle\Application\FaceDescriber` | oui |
| `Tilttek\AccessibleDiceBundle\Application\RollAnnouncer` | oui |
| `Tilttek\AccessibleDiceBundle\Application\AccessibleDice` | oui |
| `Tilttek\AccessibleDiceBundle\Infrastructure\Twig\AccessibleDiceExtension` | oui, avec Twig |

| Ressources | Ce qu'elles sont |
|---|---|
| `assets/src/dice_controller.js` | Le contrôleur `tilttek--accessible-dice-bundle--dice` |
| `assets/src/lib/dice.js` | L'expression d'un choix et les phrases des jets |
| `assets/src/lib/announcer.js` | La file des annonces |
| `assets/styles/accessible-dice.css` | La feuille de style : les cibles, le focus, les formes et le mouvement |
