<!-- phil-dev source-sha256=8487c59fd256f26ea9122db2d25c0aa335c571d167ea4a959e759cad4d1ce7d1 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\LarpCharactersExceptionInterface` : l'attraper les attrape
toutes.

| Exception | Étend | Lancée quand |
|---|---|---|
| `InvalidLarpCharacters` | `InvalidArgumentException` | Un champ, une section, un gabarit, un personnage, une valeur, un lot ou une forme stockée est hors de sa forme ou de ses bornes. |
| `UnknownField` | `OutOfBoundsException` | On demande à un gabarit, à un personnage ou à un lot un champ que le gabarit ne déclare pas. |
| `NotResponsible` | `RuntimeException` | Un membre qui ne tient pas sa responsabilité pour le jeu demande une liste de soins ; aucune note n'est lue. |

## Messages

| Message | Cause |
|---|---|
| `Field "hit-points" holds a whole number from 1 to 10.` | Une valeur hors des bornes de son champ. |
| `Field "faction" holds one of its options.` | Un choix qui n'est pas une option. |
| `Field "spells" holds "Fireball" only with one of these in field "class": Mage, Sorcerer.` | Un choix sans celui qu'il exige. |
| `A requirement names the option "Ice", which field "spells" does not offer.` | Une exigence qui ne suit pas les champs. |
| `The sheet template of "passes" has the field "title" twice.` | Une clé déclarée deux fois. |
| `The sheet template of "passes" declares no field "class".` | Une clé inconnue. |
| `Character "aldric" is written against "passes" version 1, not version 2 of "passes": rebase it first.` | Un lot de personnages d'une autre version. |
| `Field "killable" has no order: sort by a text, a number or a choice.` | Un lot trié par un champ sans ordre. |
| `sections[1].fields[0].type: one of text, long-text, number, choice, choices, yes-no, list.` | Une forme stockée hors de sa forme, avec son lieu. |
| `template: the character was written against another version than 2: rebase it.` | Un personnage lu avec une autre version de son gabarit. |
| `"chef" does not answer for safety at "passes": the care roster is not drawn.` | Une liste de soins demandée sans sa responsabilité. |
| `The appendices add 200 inserts at most to the sheet of "aldric".` | Des annexes qui ajoutent trop à une fiche. |
| `history: A résumé shared with everyone names no team.` | Un CV stocké dont le consentement ne tient pas ensemble. |
