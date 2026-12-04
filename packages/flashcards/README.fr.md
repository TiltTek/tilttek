<!-- phil-dev source-sha256=6979d4076a295bf6901680e94bac233ac8280c46d7b7ae172b75c73fe6a9691b -->
# tilttek/flashcards

**Apprenez par cœur les règles et les tables d'un système de jeu : révisez des cartes tirées de ses règles et de ses
tables de référence, chacune montrée de nouveau juste avant d'être oubliée.**

tilttek/flashcards transforme ce qu'un système de jeu décrit déjà en cartes à apprendre. Une condition, une
compétence, un attribut ou un jet nommé de `tilttek/rpg-systems`, ou n'importe quelle règle de `tilttek/rules-lookup`,
donne une carte dont le titre est au recto — `Prone` — et le texte au verso ; une ligne d'une table de référence de
`tilttek/reference-tables` donne une carte dont la table et la ligne sont au recto — `Armor — Plate` — et la cellule
d'une colonne au verso — `18`. `phil/spaced-repetition` planifie les cartes : l'apprenant répond Again, Hard, Good ou
Easy, et la carte revient quand son rappel tomberait à la rétention visée.

- **Tirées, non copiées.** Une carte est identifiée par son origine — `rule/srd-5.2@5.2.1:condition.prone`,
  `table/srd-5.2/armor/plate/ac` —, si bien que la même règle tirée de nouveau garde son horaire. Chaque carte garde la
  source et la licence de sa matière, et un paquet de cartes mentionne chaque source une seule fois.
- **Dans les deux sens.** Une carte demande du nom vers son sens, du sens vers le nom, ou les deux, chacune avec son
  propre horaire.
- **Dans la langue du lecteur.** Les rectos et les versos sont des textes par locale, avec les replis de
  `tilttek/rpg-systems`.
- **Des sessions.** Les cartes d'un paquet à réviser maintenant, dans l'ordre : cartes en apprentissage, puis révisions
  échues les plus susceptibles d'être oubliées d'abord, puis cartes neuves dans l'ordre du paquet, chacune dans une
  limite ; avec ce que le paquet contient au-delà des limites.
- **Des boutons qui montrent leur attente.** L'attente que donnerait chacune des quatre réponses, « 10 min »,
  « 2 jours ».
- **Une matière modifiée.** L'empreinte de chaque carte dit quelles cartes enseignent maintenant autre chose, pour que
  leurs horaires puissent recommencer, et quelles cartes ont été ajoutées ou retirées.
- **Des réponses saisies.** Une réponse saisie est comparée au verso sans égard à la casse, aux accents, à la
  ponctuation ni aux espaces : une faute d'une lettre est proche, un mauvais nombre est faux, et le verdict propose
  Good, Hard ou Again.

C'est une bibliothèque PHP simple, fondée sur `phil/spaced-repetition`, `tilttek/rpg-systems`, `tilttek/rules-lookup`
et `tilttek/reference-tables`. Elle ne garde aucun état : les paquets de cartes et les horaires des apprenants
appartiennent à l'application.

## État

| Partie | État |
|---|---|
| `Flashcard`, `CardKind`, `Direction` : les cartes, leurs faces, leur source, les cartes inverses, les empreintes | Implémenté et testé |
| `CardsFromRules`, `CardsFromTables` : les cartes tirées des règles, des systèmes et des tables de référence | Implémenté et testé |
| `Deck`, `DeckChanges` : les paquets, leurs catégories et leurs sources, les cartes ajoutées, modifiées et retirées | Implémenté et testé |
| `Study`, `StudySession`, `StudyItem` : les sessions, les réponses, les attentes, les horaires remis à neuf | Implémenté et testé |
| `AnswerCheck`, `Verdict` : les réponses saisies comparées au verso | Implémenté et testé, avec fuzzing |
| Un bundle Symfony avec ses pages de révision et son magasin d'horaires | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation, une première session. |
| [Cartes et paquets](doc/fr/cards.md) | Les cartes, les identifiants, les sources, les sens, les paquets et les changements. |
| [Étude](doc/fr/studying.md) | Les sessions, les réponses, les attentes, les réponses saisies et les horaires à garder. |
| [Points d'extension](doc/fr/extension-points.md) | Ce que l'application fournit, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | `FlashcardsExceptionInterface` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzzing et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/flashcards
```

```php
use Phil\SpacedRepetition\Rating;
use Tilttek\Flashcards\CardsFromRules;
use Tilttek\Flashcards\Deck;
use Tilttek\Flashcards\Direction;
use Tilttek\Flashcards\Study;
use Tilttek\RpgSystems\Translations;

$deck = new Deck('conditions', Translations::of(['en' => 'Conditions', 'fr' => 'États']),
    new CardsFromRules()->fromSystem($system, Direction::Both, 'condition'));

$study = new Study();
$session = $study->session($deck, $schedulesOfThisLearner, new DateTimeImmutable());

$item = $session->first();
echo $item->flashcard->front('fr');                 // « À terre »
$study->waits($item, new DateTimeImmutable());      // [1 => 60, 2 => 330, 3 => 600, 4 => 604800]

$outcome = $study->answer($item, Rating::Good, new DateTimeImmutable());
// Keep $outcome->card, the new schedule, and $outcome->log, the review.
```

## Prérequis

PHP 8.5 ou une version plus récente, avec les extensions `intl` et `mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
