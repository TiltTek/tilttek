<!-- phil-dev source-sha256=c0e26f4536ea12713932a4db99583ec8e73dae31a9aac8607ab56acd3704d552 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Dire comment un système crée un personnage | Écrivez des documents de règles et nommez-les dans `rules`. |
| Donner les systèmes | Enregistrez `Tilttek\RpgSystems\Systems`, ou nommez un autre service dans `systems`. |
| Donner les tables | Écrivez les listes et les générateurs de `tilttek/generator-bundle`. |
| Créer une fiche de personnage | Implémentez `CharacterTaker` et nommez-le dans `character_taker`. |
| Réagir à un tirage | Écoutez `Tilttek\RandomCharacter\Event\CharacterRolled`. |
| Tirer dans votre propre code | Demandez `CharacterRoller` et `RulesCatalogue`. |
| Changer une page | Remplacez son gabarit dans `templates/bundles/TilttekRandomCharacterBundle/`. |

## Créer une fiche

Le bundle ne garde aucun personnage, et ne connaît ni vos membres ni leurs fiches. `CharacterTaker` dit qui peut créer
une fiche du personnage de la page, et la crée. Avec `tilttek/character-sheet`, `SheetFiller` est un service :

```php
use App\Entity\Member;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;
use Tilttek\RandomCharacter\Exception\InvalidEdit;
use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RandomCharacterBundle\Application\Contract\CharacterTaker;
use Tilttek\RandomCharacterBundle\Application\Exception\TakingRefused;

final readonly class SheetTaker implements CharacterTaker
{
    public function __construct(private SheetFiller $filler, private Security $security, private UrlGeneratorInterface $urls)
    {
    }

    public function mayTake(RandomCharacter $character): bool
    {
        return $this->security->isGranted('ROLE_PLAYER');
    }

    public function take(RandomCharacter $character): string
    {
        $member = $this->security->getUser();
        \assert($member instanceof Member);
        $owner = 'member-'.$member->id;
        $id = 'sheet-'.hash('xxh128', implode("\0", [$owner, $character->rules, $character->seed]));

        try {
            $this->filler->create($character, $id, $owner);
        } catch (SheetConflict) {
            // The button was pressed twice: the sheet is there already.
        } catch (InvalidEdit|InvalidSheet|SheetRefused $refused) {
            throw TakingRefused::because('This character does not fit your sheet.', $refused);
        }

        return $this->urls->generate('app_sheet', ['id' => $id]);
    }
}
```

`mayTake()` décide si le bouton est montré, et est redemandé quand on le presse : un visiteur qui ne peut pas est
envoyé à la connexion du pare-feu, et un membre est refusé. Le message de `TakingRefused` est affiché sur la page :
écrivez-le dans la langue de la personne. Le personnage donné à `take()` est tiré de nouveau de sa graine : rien de lui
ne vient du formulaire.

Les identifiants d'une fiche et de son propriétaire commencent par une lettre et ne contiennent pas de `@` : le numéro
d'un membre a besoin d'un préfixe, et une adresse courriel est refusée. Le champ `name` nomme la fiche : pour des
règles qui n'en ont pas, donnez un `name` à `create()`. Les attributs que les règles ne remplissent pas ont besoin
d'une valeur : passez-les dans `defaults`, comme le montre la [page][sheets] de la librairie.

## L'événement

`CharacterRolled` est envoyé quand le bouton est pressé, une fois : ouvrir l'adresse d'un personnage ne le dit à
personne. Il contient les clés des règles et du système, jamais la graine ni les valeurs. Un écouteur qui échoue est
consigné au journal, et le personnage est montré quand même.

## Les services

| Service | Rôle |
|---|---|
| `Tilttek\RandomCharacter\CharacterRoller` | Tire un personnage, et envoie l'événement. |
| `Tilttek\RandomCharacter\RulesCatalogue` | Les règles des documents, par clé et par système. |
| `Tilttek\RandomCharacter\CharacterSheet\SheetFiller` | Remplit une fiche, quand `tilttek/character-sheet` est installé et que l'application enregistre ses `CharacterSheets`. |

[sheets]: https://github.com/TiltTek/random-character/blob/main/doc/fr/character-sheet.md
