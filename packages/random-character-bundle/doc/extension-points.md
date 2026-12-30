# Extension points

The package is in `0.x`: its extension points are stable only from its version 1.0. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Say how a system makes a character | Write documents of the rules and name them in `rules`. |
| Give the systems | Register `Tilttek\RpgSystems\Systems`, or name another service in `systems`. |
| Give the tables | Write the lists and the generators of `tilttek/generator-bundle`. |
| Make a character sheet | Implement `CharacterTaker` and name it in `character_taker`. |
| React to a roll | Listen to `Tilttek\RandomCharacter\Event\CharacterRolled`. |
| Roll in your own code | Ask for `CharacterRoller` and `RulesCatalogue`. |
| Change a page | Override its template in `templates/bundles/TilttekRandomCharacterBundle/`. |

## Make a sheet

The bundle keeps no character, and knows neither your members nor their sheets. `CharacterTaker` says who may make a
sheet of the character on the page, and makes it. With `tilttek/character-sheet`, `SheetFiller` is a service:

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

`mayTake()` decides whether the button is shown, and is asked again when it is pressed: a visitor who may not is sent to
the login of the firewall, and a member is refused. The message of `TakingRefused` is shown on the page: write it in the
language of the person. The character given to `take()` is rolled again from its seed: nothing of it comes from the form.

The identifiers of a sheet and of its owner start with a letter and hold no `@`: a number of a member needs a prefix,
and an email address is refused. The field `name` names the sheet: for rules that have none, give a `name` to `create()`.
Attributes that the rules do not fill need a value: pass them in `defaults`, as the library's [page][sheets] shows.

## The event

`CharacterRolled` is dispatched when the button is pressed, once: opening the address of a character tells nobody. It
holds the keys of the rules and of the system, never the seed or the values. A listener that fails is logged, and the
character is shown all the same.

## The services

| Service | Role |
|---|---|
| `Tilttek\RandomCharacter\CharacterRoller` | Rolls a character, and dispatches the event. |
| `Tilttek\RandomCharacter\RulesCatalogue` | The rules of the documents, by key and by system. |
| `Tilttek\RandomCharacter\CharacterSheet\SheetFiller` | Fills a sheet, when `tilttek/character-sheet` is installed and the application registers its `CharacterSheets`. |

[sheets]: https://github.com/TiltTek/random-character/blob/main/doc/character-sheet.md
