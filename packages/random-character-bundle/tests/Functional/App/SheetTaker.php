<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional\App;

use Override;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;
use Tilttek\RandomCharacter\Exception\InvalidEdit;
use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RandomCharacterBundle\Application\Contract\CharacterTaker;
use Tilttek\RandomCharacterBundle\Application\Exception\TakingRefused;

/**
 * The taker of the documentation, for a member who is always the same.
 */
final readonly class SheetTaker implements CharacterTaker
{
    public const string MEMBER = 'member-1';

    public function __construct(private SheetFiller $filler)
    {
    }

    public static function id(string $rules, string $seed): string
    {
        return 'sheet-'.hash('xxh128', implode("\0", [self::MEMBER, $rules, $seed]));
    }

    #[Override]
    public function mayTake(RandomCharacter $character): bool
    {
        return true;
    }

    #[Override]
    public function take(RandomCharacter $character): string
    {
        $id = self::id($character->rules, $character->seed);

        try {
            $this->filler->create($character, $id, self::MEMBER);
        } catch (SheetConflict) {
            // The button was pressed twice: the sheet is there already.
        } catch (InvalidEdit|InvalidSheet|SheetRefused $refused) {
            throw TakingRefused::because('This character does not fit your sheet.', $refused);
        }

        return '/sheets/'.$id;
    }
}
