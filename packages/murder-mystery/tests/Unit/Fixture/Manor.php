<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Tests\Unit\Fixture;

use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Character;
use Tilttek\MurderMystery\Clue;
use Tilttek\MurderMystery\HostGuide;
use Tilttek\MurderMystery\Mystery;

/**
 * The script of the tests: three rounds, a butler, a cook and an heir who may stay unplayed; the cook did it, with the
 * rope, for revenge.
 */
final class Manor
{
    private function __construct()
    {
    }

    public static function mystery(string $id = 'manor'): Mystery
    {
        return new Mystery(
            $id,
            'Death at the Manor',
            3,
            [
                new Character('butler', 'Mr. Graves', 'Has served the family for forty years.', ['You polished the silver.', '', 'You saw the cook in the garden.']),
                new Character('cook', 'Mrs. Pike', 'Rules the kitchen.', ['You were in the kitchen.', 'You hid the rope.', 'You did it.']),
                new Character('heir', 'Lady Ada', 'Back from abroad.', ['You arrived late.'], optional: true),
            ],
            new Accusation('cook', 'rope', 'revenge'),
            ['candlestick' => 'A silver candlestick', 'rope' => 'A length of rope'],
            ['greed' => 'Greed', 'revenge' => 'Revenge'],
            [
                new Clue('will', 'The will leaves everything to the heir.', 1),
                new Clue('note', "A note in the butler's pocket.", 2, 'butler'),
                new Clue('footprint', 'A muddy footprint by the door.'),
                new Clue('letter', 'A letter for the heir.', character: 'heir'),
            ],
            guide: new HostGuide("Good evening.\nDinner is served.", ['Serve the starters; move on once everyone has spoken.', '', 'The lights go out.']),
        );
    }
}
