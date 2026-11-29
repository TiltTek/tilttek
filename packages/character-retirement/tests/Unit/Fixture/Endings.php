<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit\Fixture;

use DateTimeImmutable;
use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Fate;
use Tilttek\CharacterRetirement\FrozenSheet;
use Tilttek\CharacterRetirement\Visibility;

/**
 * Endings and frozen sheets built in one line for the tests of the values and of the store.
 */
final class Endings
{
    private function __construct()
    {
    }

    public static function frozen(): FrozenSheet
    {
        return new FrozenSheet('Wren', 'lanterns', 3, ['str' => 14], ['str_mod' => 2], ['ki' => 1], ['mail' => ['name' => 'Chain mail', 'quantity' => 1]], ['faction' => 'Lamplighters']);
    }

    public static function ending(
        string $id = 'ending-1',
        string $sheet = 'sheet-1',
        string $owner = 'member-1',
        string $campaign = 'campaign-7',
        string $at = '2026-11-29 20:00',
        Visibility $visibility = Visibility::Private,
        ?string $returnedAt = null,
    ): Ending {
        return new Ending(
            $id,
            $sheet,
            $owner,
            $campaign,
            Fate::Died,
            new DateTimeImmutable($at),
            self::frozen(),
            visibility: $visibility,
            returnedAt: null === $returnedAt ? null : new DateTimeImmutable($returnedAt),
        );
    }
}
