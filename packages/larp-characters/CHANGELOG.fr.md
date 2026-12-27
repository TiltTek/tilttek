<!-- phil-dev source-sha256=49688885f4a3c13a7600a319058a111d7372e7f1ce73fb6209b19f3cb78eec8b -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-characters` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `Requirement` et `SheetTemplate::withRequirements()` : une option de la fiche peut en exiger une autre, tel sort telle
  classe. Un personnage qui ne respecte pas une exigence est refusé à l'écriture, et un passage à un autre gabarit met
  le choix de côté, avec sa raison. `SheetTemplate::unmetBy()` donne la première exigence non respectée.
- `Character::withValues()` écrit plusieurs valeurs d'un coup et ne vérifie les exigences qu'ensuite, pour qu'une classe
  et ses sorts changent ensemble.
- La forme stockée d'un gabarit prend une clé `requirements`, omise quand il n'y en a aucune : les formes déjà gardées
  se lisent comme avant.

### Modifié

- `Character::without()` refuse, par `InvalidLarpCharacters`, de retirer une valeur qu'une autre exige ; un gabarit sans
  exigence n'est pas concerné.

## 0.1.0-alpha - 2026-12-18

### Ajouté

- `Field`, `FieldType` et `Visibility` : un champ qu'un jeu déclare, de sept types — une ligne de texte, un texte long,
  un nombre entier à moins d'un milliard de zéro, un choix, des choix, oui ou non, une liste de lignes —, avec une clé
  de 1 à 64 caractères, un libellé de 1 à 200, des textes de 1 à 100 000 caractères, 1 à 100 options de 1 à 100
  caractères chacune une fois, des listes de 1 à 500 lignes ; requis ou non, lu par le joueur ou par l'équipe ;
  `required()`, `forTeam()`, `withVisibility()` et `withLabel()` immuables ; `accept()` vérifie une valeur et donne sa
  forme canonique, les choix dans l'ordre des options.
- `Section` et `SheetTemplate` : 1 à 50 sections d'au moins un champ, 300 champs au plus, chaque clé une fois, sous
  l'identifiant du jeu et une version de 1 à 1 000 000 ; `field()`, `has()`, `fields()`, `isSameAs()`, `character()`
  et `rebase()`.
- `Character` : un identifiant, un nom, le nom de son joueur ou null, les valeurs vérifiées à l'écriture ; `with()`,
  `without()`, `withName()` et `withPlayer()` immuables ; `value()`, `values()` dans l'ordre du gabarit, `missing()`,
  `isComplete()` et `rebasedOn()`.
- `Rebase` et `SetAside` : un personnage passé à une autre version de son gabarit, les valeurs que le gabarit refuse
  mises de côté avec leur raison ; `isLossless()`.
- `Batch`, `Copy`, `Order`, `Group`, `Sheet`, `SheetSection` et `Line` : jusqu'à 5 000 fiches d'un même gabarit, chaque
  personnage une fois ; la copie des joueurs ou celle de l'équipe ; les fiches incomplètes retenues sauf avec
  `withIncomplete()` ; triées dans l'ordre donné, par nom ou par joueur, ou par un texte, un nombre ou un choix, sans
  valeur en dernier, les noms et les textes dans la collation Unicode de la langue de `collatedIn()` (`ext-intl`, sans
  tenir compte de la casse, accents gardés, `und` par défaut) ; en enveloppes selon un choix, dans l'ordre de ses
  options, les personnages sans valeur en dernier ; lignes vides avec `withBlanks()`.
- `HtmlSheets` et `Words` : le lot en un seul fragment HTML échappé, une couverture par enveloppe, les paragraphes et
  les sauts de ligne d'un texte long gardés, les choix et les listes à puces ; `css()` commence une page par fiche et
  par couverture.
- `TemplateCodec` et `CharacterCodec` : les formes stockées, version 1, chaque clé exacte, chaque type de champ avec
  ses propres clés, le lieu de chaque refus nommé ; un personnage lu avec sa propre version du gabarit, ou passé à une
  autre.
- `Contract\Appendix` et `Insert` : une fiche assemblée depuis d'autres sources, comme les intrigues de
  tilttek/larp-plots, par `Batch::withAppendices()` — jusqu'à 20 annexes et 200 encarts par fiche, un texte et jusqu'à
  10 notes d'équipe de 100 000 caractères chacun par encart — ; les notes de l'équipe retirées de la copie des joueurs
  quoi que donne l'annexe ; `HtmlSheets` imprime chaque encart après les champs, ses notes d'équipe dans un `aside`.
- `Responsibility`, `Stewards`, `CareNote`, `Contract\CareNotes`, `CareRoster` et `CareLine` : les régimes pour la
  cuisine et les notes de sécurité pour l'équipe de sécurité, par nom de personnage, tirés seulement pour un
  responsable qui tient cette responsabilité, à partir des notes que le site lit de phil/meal-planning et de
  phil/participant-safety-info ; la bibliothèque ne les garde jamais.
- `PlayHistory`, `PlayRecord`, `PlayRole`, `Sharing`, `Reader` et `PlayHistoryCodec` : un CV de GNiste de jusqu'à 500
  jeux, lu par personne d'autre tant que son titulaire n'y consent pas — aux équipes de 1 à 50 jeux, ou à tous —, le
  moment du consentement gardé, retiré sur-le-champ par `private()` ; les entrées cachées lues par le seul titulaire ;
  la forme stockée refuse un consentement qui ne tient pas ensemble.
- `Exception\LarpCharactersExceptionInterface`, `InvalidLarpCharacters`, `UnknownField` et `NotResponsible`.
- Les cibles de fuzzing `template`, `character` et `resume`, et le banc de 1 000 personnages sur 60 champs : relus,
  passés à une autre version, triés et groupés, imprimés en HTML.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
