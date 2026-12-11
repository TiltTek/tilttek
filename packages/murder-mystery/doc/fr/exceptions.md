<!-- phil-dev source-sha256=9e721ab18f418a68a16b2da1f16b9092d737233927ea2ec9360f2053ca16d6ce -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\MysteryExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidMystery` | Un identifiant est hors de la forme de tilttek/puzzle-builder ; un nom, une présentation, une partie de livret, un indice, un titre ou un libellé est trop long, vide ou contient un caractère de contrôle ; les tours, les personnages, les indices, les armes, les mobiles, les parties d'un livret ou une révision sont hors de leurs bornes ; un identifiant est donné deux fois ; un indice ou la solution nomme ce que le scénario ne contient pas ; une accusation nomme une arme ou un mobile que le scénario ne contient pas, ou en omet un que la solution demande ; l'hôte joue un rôle ; une soirée est prévue sans être neuve ; un indice n'est pas un de ceux que l'hôte remet. Hérite d'`InvalidArgumentException`. | `No weapon "knife" in the mystery.` |
| `Exception\MysteryConflict` | Un identifiant est pris ; un autre invité joue le personnage ; un coup vient hors de son étape — un rôle après le premier tour, un tour hors des tours, un indice avant le premier tour ou après le dénouement, une accusation hors des accusations, un résultat avant le dénouement ; personne ne joue un personnage dont la soirée a besoin ; un indice est déjà remis ; une soirée a d'abord été enregistrée par un autre rédacteur. Hérite de `DomainException`. | `Nobody plays the character "butler" yet.` |
| `Exception\NotAllowed` | Un invité anime la soirée, lit le livret d'un autre, ou l'hôte accuse. Hérite de `DomainException`. | `Only the host runs the party.` |
| `Exception\MysteryNotFound` | Aucun mystère n'a l'identifiant. Hérite de `DomainException`. | `No mystery "manor".` |
| `Exception\PartyNotFound` | Aucune soirée n'a l'identifiant, le membre n'y prend pas part, ou un livret est demandé pour un invité sans rôle. Hérite de `DomainException`. | `No party "evening".` |

Une proposition qu'`Accusation::fromGuess()` ou `Accusation::check()` ne sait pas lire lève l'`InvalidAnswer` de
tilttek/puzzle-builder, comme le demande son contrat `AnswerCheck` : puzzle-builder ne la compte alors pas comme un
essai.
