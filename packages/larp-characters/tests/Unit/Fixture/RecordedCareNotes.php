<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit\Fixture;

use Tilttek\LarpCharacters\CareNote;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Contract\CareNotes;

/**
 * The care notes of the tests, by character, with the characters they were asked for.
 */
final class RecordedCareNotes implements CareNotes
{
    /** @var list<string> */
    public array $asked = [];

    public function of(Character $character): ?CareNote
    {
        $this->asked[] = $character->id;

        return match ($character->id) {
            'aldric' => new CareNote('Vegetarian', 'Asthma: inhaler in the left pocket.'),
            'brenna' => new CareNote(safety: 'Epilepsy: no strobe.'),
            'elan' => new CareNote('No nuts.'),
            default => null,
        };
    }
}
