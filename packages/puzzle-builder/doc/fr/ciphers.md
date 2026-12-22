<!-- phil-dev source-sha256=86239d5981d4c1444962b2756c69456c8141169c9e340bfca169a21059af36ea -->
# Chiffres de jeu

Trois chiffres que les joueurs résolvent à la main, pour écrire le texte d'une énigme ou une lettre de la campagne.
Chacun implémente `Cipher\GameCipher` : son `name()`, `encipher($plainText, $key)` et `decipher($cipherText, $key)`. Le
même texte avec la même clé donne toujours le même résultat.

| Chiffre | Nom | Clé | `Attack at dawn!` |
|---|---|---|---|
| `Cipher\Caesar` | `caesar` | Un décalage de `-25` à `25`, ou la lettre que devient `A` : `3` ou `D` | `Dwwdfn dw gdzq!` |
| `Cipher\Vigenere` | `vigenere` | Un mot-clé de 1 à 100 lettres : `LEMON` | `Lxfopv ef rnhr!` |
| `Cipher\Pigpen` | `pigpen` | Un mot-clé de 100 lettres au plus, ou rien | `⌟⟩⟩⌟⌞⊔̇ ⌟⟩ ⊐⌟∨̇□̇!` |

```php
use Tilttek\PuzzleBuilder\Cipher\Vigenere;

$vigenere = new Vigenere();
$vigenere->encipher('Meet me at the old oak', 'TILTTEK');   // the text handed to the players
$vigenere->decipher($enciphered, 'TILTTEK');                // "Meet me at the old oak"
```

## Ce qui est chiffré, ce qui est gardé

- Seules les 26 lettres `A` à `Z` sont chiffrées. Les chiffres, les espaces, la ponctuation et tout autre caractère
  restent à leur place, pour que le texte garde sa forme sur la page.
- Les accents sont retirés avant le chiffrement, dans le texte comme dans un mot-clé : `é` se lit `e`. Un accent laissé
  sur une lettre dirait quelle lettre il cache. `decipher()` rend le texte sans eux.
- César et Vigenère gardent la casse de chaque lettre. Le pigpen n'en a pas : `decipher()` rend des majuscules.
- Vigenère passe à la lettre suivante de son mot-clé à chaque lettre du texte seulement, comme à la main.

## Pigpen

Chaque lettre devient le contour de sa case dans quatre grilles : `A` à `I` dans une grille de morpion, lue rangée par
rangée, `J` à `R` dans une deuxième avec un point, `S` à `V` dans un X — haut, gauche, droite, bas —, `W` à `Z` dans un
deuxième X avec un point.

| Case | En haut à gauche | En haut | En haut à droite | À gauche | Au centre | À droite | En bas à gauche | En bas | En bas à droite |
|---|---|---|---|---|---|---|---|---|---|
| Symbole | `⌟` | `⊔` | `⌞` | `⊐` | `□` | `⊏` | `⌝` | `⊓` | `⌜` |

| Pointe | Haut | Gauche | Droite | Bas |
|---|---|---|---|---|
| Symbole | `∨` | `⟩` | `⟨` | `∧` |

En texte, une case pointée est son contour suivi d'un point combinant, U+0307 : `⌟̇` est `J`. Une application qui
dessine plutôt les symboles les lit avec `Pigpen::glyphs()` : un `Cipher\PigpenGlyph` pour chaque lettre, avec sa
`Cipher\PigpenShape` et son point, et les autres caractères en texte.

Un mot-clé remplit les grilles de ses lettres d'abord, chacune une fois, puis du reste de l'alphabet dans l'ordre : avec
`TILT`, `T` est la case en haut à gauche, `I` celle du haut, `L` celle en haut à droite, et `A` celle de gauche. Une
clé vide garde l'alphabet dans l'ordre.

## Bornes

Un texte contient 20 000 caractères au plus, et une clé 100. Un texte qui n'est pas en UTF-8, une clé hors de sa forme
ou trop longue est refusé avec `Exception\InvalidCipher`, dont le message dit ce qui était attendu.

## Pas pour des secrets

Ces chiffres font une énigme ; ils ne protègent rien. Qui connaît le chiffre lit le texte à la main en quelques minutes.
Gardez la réponse d'une énigme dans sa `Answer\AnswerKey`, sur le serveur, jamais dans le seul texte chiffré.

## Dans une lettre de la campagne

`name()` et `encipher()` ont la forme de `Tilttek\InCharacterMail\Contract\GameCipherInterface` : un adaptateur de
l'application les passe à tilttek/in-character-mail, comme le montrent les [Points d'extension](extension-points.md).
