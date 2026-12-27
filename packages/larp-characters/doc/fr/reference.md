<!-- phil-dev source-sha256=1500e0353d764e70a4638e9f702f582da40291eaa7ceec2ea26c24ec87acd042 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Field` | Un champ qu'un jeu déclare : clé, libellé, type, bornes, requis, visibilité. |
| `FieldType` | Texte, texte long, nombre, choix, choix multiples, oui ou non, liste. |
| `Visibility` | Lu par le joueur, ou par l'équipe seulement. |
| `Section` | Une partie titrée d'une fiche et ses champs. |
| `SheetTemplate` | La fiche d'un jeu, à une version. |
| `Requirement` | Une option de la fiche qui en exige une autre. |
| `Character` | Un personnage d'un jeu, son joueur et ses valeurs. |
| `Rebase` | Un personnage passé à une autre version de son gabarit. |
| `SetAside` | Une valeur que l'autre version n'accepte plus, et pourquoi. |
| `Batch` | Les fiches imprimées ensemble : copie, ordre, collation, enveloppes, annexes, lignes vides, fiches incomplètes. |
| `Copy` | La copie des joueurs ou celle de l'équipe. |
| `Order` | Dans l'ordre donné, par nom, par joueur, par un champ. |
| `Group` | Une enveloppe : une option et ses fiches. |
| `Sheet` | La fiche d'un personnage telle qu'imprimée. |
| `SheetSection` | Une section imprimée sur une fiche, avec ses lignes. |
| `Line` | Un champ imprimé sur une fiche, avec sa valeur ou vide. |
| `Contract\Appendix` | Une source qui ajoute des encarts après chaque fiche d'un lot, comme `PlotAppendix` de tilttek/larp-plots. |
| `Insert` | Une partie qu'une annexe ajoute après une fiche : titre, texte, notes d'équipe. |
| `HtmlSheets` | Un lot en un seul fragment HTML, et sa feuille de style. |
| `Words` | Les mots qu'une fiche imprimée écrit elle-même. |
| `TemplateCodec` | La forme stockée d'un gabarit. |
| `CharacterCodec` | La forme stockée d'un personnage, lue ou passée à une autre version. |
| `Responsibility` | La cuisine ou la sécurité. |
| `Stewards` | Les membres de l'équipe responsables de la cuisine ou de la sécurité. |
| `CareNote` | Le régime et la note de sécurité du joueur d'un personnage, lus du site. |
| `Contract\CareNotes` | Où le site trouve la note de soins du joueur d'un personnage. |
| `CareRoster` | Les régimes ou les notes de sécurité par nom de personnage, pour un responsable. |
| `CareLine` | Un personnage d'une liste de soins, avec sa note. |
| `PlayHistory` | Un CV de GNiste et le consentement à le partager. |
| `PlayRecord` | Un jeu d'un CV. |
| `PlayRole` | Joueur, personnage non joueur, organisateur. |
| `Sharing` | Personne, les équipes des jeux nommés, tout le monde. |
| `Reader` | Qui lit un CV : son titulaire, l'équipe d'un jeu, n'importe qui. |
| `PlayHistoryCodec` | La forme stockée d'un CV, avec son consentement. |
| `Exception\LarpCharactersExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidLarpCharacters` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\UnknownField` | Un champ que le gabarit ne déclare pas. |
| `Exception\NotResponsible` | Une liste de soins demandée par un membre sans sa responsabilité. |
