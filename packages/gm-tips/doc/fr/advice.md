<!-- phil-dev source-sha256=97cf961405d0d90cbb38ed994c30b5907c2be6776acaf1e9d208b2f640f7b7c2 -->
# Situations et conseils

## Les conseils

Un `Tip` est un conseil, assez court pour être lu à la table :

| Partie | Forme |
|---|---|
| `id` | Un slug — des lettres minuscules et des chiffres joints par des traits d'union simples — de 64 octets au plus, unique dans son recueil. |
| `title` | Une ligne d'UTF-8, de 255 octets au plus. |
| `advice` | Du texte brut en UTF-8, de 4 096 octets au plus ; l'application l'échappe comme tout autre texte quand elle l'affiche. |
| `tags` | Les situations auxquelles il répond : au moins un slug ; une étiquette répétée compte une fois. |
| `moments` | Les moments de la séance où il convient ; aucun veut dire tous. |
| `sources` | Les œuvres dont il s'inspire : un titre, un auteur et, au plus, un lien http ou https. |

## Les situations et les moments

Une étiquette nomme une situation. `Tag` contient les treize auxquelles répondent les conseils fournis :

| Étiquette | La situation |
|---|---|
| `quiet-player` | Un joueur qui parle peu. |
| `dominant-player` | Un joueur qui prend toute la place. |
| `new-player` | Un joueur nouveau au jeu ou à la table. |
| `missing-player` | Un joueur absent. |
| `dragging-fight` | Un combat qui continue une fois joué. |
| `off-script` | Les joueurs font ce qui n'était pas prévu. |
| `stalled-investigation` | Les joueurs sont bloqués dans une enquête. |
| `low-energy` | La table est fatiguée ou distraite. |
| `rules-dispute` | La table n'est pas d'accord sur une règle. |
| `running-late` | La séance manque de temps. |
| `discomfort` | Un joueur semble mal à l'aise avec le contenu. |
| `short-on-prep` | Le meneur a peu de temps pour préparer. |
| `wrap-up` | La séance se termine. |

Une application étiquette ses propres conseils avec celles-ci ou avec ses propres slugs. `Moment` nomme le moment où
le meneur demande : `Preparation`, `Opening`, `Play`, `Closing`, `Afterwards`.

Une `Situation` est ce à quoi le meneur fait face : un moment et 1 à 16 étiquettes.

## Comment le conseiller choisit

`Advisor::advise()` choisit, dans son recueil, les conseils qui conviennent au moment de la situation et partagent au
moins une étiquette avec elle. Chacun revient comme un `Advice`, avec les étiquettes du conseil que la situation
nommait.

- Les conseils qui partagent plus d'étiquettes viennent d'abord.
- Entre conseils qui en partagent autant, l'ordre est tiré de la graine : la graine, un octet nul et l'identifiant du
  conseil, hachés avec xxHash32, en ordre croissant. La même graine donne le même ordre ; donnez l'identifiant de la
  séance ou du jour comme graine pour varier les conseils de l'un à l'autre.
- Les identifiants donnés dans `$exclude` sont écartés : les conseils déjà montrés, ou ceux que le meneur a écartés.
- Au plus `$limit` conseils reviennent, 3 par défaut, de 1 à 50.

## Les conseils fournis

`BuiltInTips::english()` et `BuiltInTips::french()` donnent les mêmes dix-sept conseils, avec les mêmes identifiants,
étiquettes, moments et sources ; `BuiltInTips::forLocale()` donne les conseils français pour une locale dont la langue
est `fr`, les anglais sinon. Chaque conseil est écrit dans ses propres mots ; un conseil qui s'inspire d'une œuvre
connue la nomme, sans la citer textuellement, avec un lien vers sa publication :

| Conseil | S'inspire de |
|---|---|
| `prepare-situations` | Justin Alexander, [« Don't Prep Plots »](https://thealexandrian.net/wordpress/4147/roleplaying-games/dont-prep-plots), The Alexandrian |
| `three-clues` | Justin Alexander, [« The Three Clue Rule »](https://thealexandrian.net/wordpress/1118/roleplaying-games/three-clue-rule), The Alexandrian |
| `let-the-dice-answer` | Tana Pigeon, [*Mythic Game Master Emulator*](https://wordmillgames.com/page/mythic-gme.html) |
| `prepare-less-but-right` | Michael E. Shea, [*Return of the Lazy Dungeon Master*](https://slyflourish.com/returnofthelazydm/) |
| `pause-and-check-in` | John Stavropoulos, la [X-Card](https://docs.google.com/document/d/1SB0jsx34bWHZWbnNIVVuMjhDkrdFGo1_hSC2BWPlI3A/edit) ; Kienna Shaw et Lauren Bryant-Monk, le [*TTRPG Safety Toolkit*](https://ttrpgsafetytoolkit.com/) |

Les autres conseils s'appuient sur la pratique courante des meneurs et ne citent aucune œuvre.
