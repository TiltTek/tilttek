<?php

declare(strict_types=1);

/*
 * The fuzz target of a murder mystery party, run by `phil-dev fuzz`. Each group of three bytes casts, uncasts, starts,
 * opens a round, hands out a clue, accuses or reveals, as the host, a guest or a stranger. Any input gives results or
 * the library's own exception, never another error, and the party keeps its promises: a refused move writes nothing,
 * only the host moves the evening on, a guest reads no part of their booklet beyond the round reached nor a clue meant
 * for another character, a character is played once, an accusation answers the guest with their own guess alone, and
 * the solution stays hidden until the reveal.
 */
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Character;
use Tilttek\MurderMystery\Clue;
use Tilttek\MurderMystery\Exception\MysteryExceptionInterface;
use Tilttek\MurderMystery\MurderMystery;
use Tilttek\MurderMystery\Mystery;
use Tilttek\MurderMystery\Party;
use Tilttek\MurderMystery\PartyStage;
use Tilttek\MurderMystery\Store\InMemoryMysteryStore;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $store = new InMemoryMysteryStore();
    $mysteries = new MurderMystery($store);
    $mysteries->addMystery(new Mystery(
        'manor',
        'Death at the Manor',
        2,
        [
            new Character('butler', 'Butler', 'Serves.', ['b1', 'b2']),
            new Character('cook', 'Cook', 'Cooks.', ['c1', 'c2']),
            new Character('heir', 'Heir', 'Inherits.', ['h1'], optional: true),
        ],
        new Accusation('cook', 'rope'),
        ['rope' => 'Rope', 'knife' => 'Knife'],
        clues: [
            new Clue('will', 'Will.', 1),
            new Clue('note', 'Note.', 2, 'butler'),
            new Clue('footprint', 'Footprint.'),
            new Clue('letter', 'Letter.', character: 'heir'),
        ],
    ));
    $mysteries->plan(new Party('evening', 'manor', 'host'));

    $members = ['host', 'ana', 'bob', 'eve'];
    $characters = ['butler', 'cook', 'heir', 'gardener'];
    $clues = ['will', 'note', 'footprint', 'letter'];
    $weapons = [null, 'rope', 'knife', 'axe'];

    foreach (str_split($input, 3) as $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $member = $members[$b % 4];
        $before = $store->party('evening');

        try {
            // The seeds written before the late moves keep their meaning: they hold no byte from 128 on.
            $moved = $a >= 128 ? match ($a % 2) {
                0 => $mysteries->castLate('evening', $members[$c % 4], $characters[intdiv($c, 4) % 4], $member),
                default => $mysteries->replace('evening', $members[$c % 4], $members[intdiv($c, 4) % 4], $member),
            } : match ($a % 8) {
                0, 1 => $mysteries->cast('evening', $members[$c % 4], $characters[intdiv($c, 4) % 4], $member),
                2 => $mysteries->uncast('evening', $members[$c % 4], $member),
                3 => $mysteries->start('evening', $member),
                4 => $mysteries->nextRound('evening', $member),
                5 => $mysteries->handOut('evening', $clues[$c % 4], $member),
                6 => $mysteries->accuse('evening', new Accusation($characters[$c % 4], $weapons[intdiv($c, 4) % 4]), $member),
                default => $mysteries->reveal('evening', $member),
            };
        } catch (MysteryExceptionInterface) {
            if ($before !== $store->party('evening')) {
                throw new LogicException('A refused move wrote the party.');
            }

            continue;
        }

        $party = $store->party('evening') ?? throw new LogicException('The party is gone.');
        $accused = $a < 128 && 6 === $a % 8;

        if ($accused && (!$moved instanceof Accusation || $moved->guess() !== $party->accusations[$member])) {
            throw new LogicException("An accusation answers with more than the guest's own guess.");
        }

        if ($party !== $before && 'host' !== $member && !$accused) {
            throw new LogicException('A guest moved the evening on.');
        }

        if ($a >= 128 && $before instanceof Party) {
            $kept = array_intersect_key($party->accusations, $before->accusations);

            if ($kept !== $party->accusations || array_diff_assoc($before->cast, $party->cast) !== array_diff_key($before->cast, $party->cast)) {
                throw new LogicException('A late move changed the role of a guest who stays, or gave a newcomer an accusation.');
            }
        }

        if (array_unique($party->cast) !== $party->cast) {
            throw new LogicException('A character is played twice.');
        }

        foreach ($party->cast as $guest => $character) {
            $booklet = $mysteries->booklet('evening', $guest, $guest);
            $opened = PartyStage::Playing === $party->stage ? $party->round : (PartyStage::Casting === $party->stage ? 0 : 2);

            if (count($booklet->parts) > $opened || $booklet->character !== $character) {
                throw new LogicException('A guest reads beyond the round reached, or another booklet.');
            }

            foreach ($mysteries->clues('evening', $guest) as $clue) {
                if (!$clue->isFor($character)) {
                    throw new LogicException('A guest reads a clue meant for another character.');
                }
            }

            try {
                $mysteries->result('evening', $guest);
            } catch (MysteryExceptionInterface) {
                continue;
            }

            if (PartyStage::Revealed !== $party->stage) {
                throw new LogicException('The solution shows before the reveal.');
            }
        }
    }
});
