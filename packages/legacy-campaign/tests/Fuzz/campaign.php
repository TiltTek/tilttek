<?php

declare(strict_types=1);

/*
 * The fuzz target of a legacy campaign, run by `phil-dev fuzz`. The first byte picks which of six elements start in
 * play; each group of three bytes after it seals an envelope, starts a week or makes a change. Any input gives changes or the
 * library's own exception, never another error, and the campaign keeps its promises: the journal is numbered from 1
 * without gaps and dated in order, nothing destroyed comes back, no envelope whose condition is met stays sealed, and
 * the players' sheet shows no element the table never saw and no content of a sealed envelope; and the export of the
 * game master, read back and restored elsewhere, gives the same campaign byte for byte.
 */
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\CampaignState;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\ElementStatus;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\LegacyCampaignExceptionInterface;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Sticker;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $store = new InMemoryLegacyCampaignStore();
    $campaign = new LegacyCampaign($store);
    $head = ord($input[0]);

    for ($i = 0; $i < 6; ++$i) {
        $campaign->addElement(new Element('e'.$i, 'c', 'thing', 'Thing '.$i, 0 !== ($head >> $i & 1)));
    }

    $leaf = static fn (int $byte): Condition => match ($byte % 4) {
        0 => Condition::unlocked('e'.(intdiv($byte, 4) % 6)),
        1 => Condition::destroyed('e'.(intdiv($byte, 4) % 6)),
        2 => Condition::marked('e'.(intdiv($byte, 4) % 6), 'scar'),
        default => Condition::week(1 + intdiv($byte, 4) % 5),
    };
    $destroyed = [];
    $envelopes = 0;

    foreach (str_split(substr($input, 1), 3) as $index => $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $occasion = new Occasion(new DateTimeImmutable('2026-12-10 UTC')->modify('+'.($index * 60 - $c % 90).' minutes'), 'member-gm', 'session-now', dueSession: 0 === $c % 7 ? 'session-before' : null);
        $element = 'e'.($b % 6);

        try {
            match ($a % 6) {
                0 => $campaign->addEnvelope(new Envelope('v'.$envelopes++, 'c', 'Sealed', match ($c % 4) {
                    0 => Condition::manual(),
                    1 => $leaf($b),
                    2 => Condition::allOf($leaf($b), $leaf($c)),
                    default => Condition::anyOf($leaf($b), Condition::allOf($leaf($c), $leaf($a))),
                }, 'Secret '.$b, ['e'.($c % 6), 'e'.($a % 6)])),
                1 => $campaign->unlock($element, $occasion),
                2 => $campaign->destroy($element, $occasion),
                3 => $campaign->mark($element, new Sticker(0 === $c % 2 ? 'scar' : 'wall'), $occasion),
                4 => $campaign->startNextWeek('c', $occasion),
                default => $campaign->open('v'.($b % max(1, $envelopes)), $occasion),
            };
        } catch (LegacyCampaignExceptionInterface) {
            continue;
        }

        $state = $campaign->state('c');

        foreach ($destroyed as $id => $_) {
            if (ElementStatus::Destroyed !== $state->status($id)) {
                throw new LogicException('A destroyed element came back.');
            }
        }

        for ($i = 0; $i < 6; ++$i) {
            if (ElementStatus::Destroyed === $state->status('e'.$i)) {
                $destroyed['e'.$i] = true;
            }
        }

        // An envelope sealed on a met condition waits for the next change: only after a change is none left.
        foreach (0 === $a % 6 ? [] : $store->envelopes('c') as $envelope) {
            if (!$state->isOpened($envelope->id) && $envelope->condition->isMetBy($state)) {
                throw new LogicException('An envelope whose condition is met stays sealed after a change.');
            }
        }
    }

    $journal = $store->journal('c');
    $previous = null;

    foreach ($journal as $position => $change) {
        if ($change->sequence !== $position + 1 || (null !== $previous && $change->occasion->at < $previous)) {
            throw new LogicException('The journal has a gap, or a change dated before the one it follows.');
        }

        $previous = $change->occasion->at;
    }

    $replayed = CampaignState::replay($store->elements('c'), $journal);
    $sheet = $campaign->sheet('c', Perspective::Players);

    foreach ($sheet->elements as $line) {
        if (!$replayed->isRevealed($line->element->id)) {
            throw new LogicException('The players see an element the table never saw.');
        }
    }

    foreach ($sheet->sealed() as $view) {
        if (null !== $view->content || [] !== $view->unlocks || null !== $view->condition) {
            throw new LogicException('The players read inside a sealed envelope.');
        }
    }

    $json = json_encode($campaign->export('c', Perspective::GameMaster), \JSON_THROW_ON_ERROR);
    $restored = new LegacyCampaign(new InMemoryLegacyCampaignStore());
    $restored->restore(CampaignExport::read(json_decode($json, true, 512, \JSON_THROW_ON_ERROR)));

    if (json_encode($restored->export('c', Perspective::GameMaster), \JSON_THROW_ON_ERROR) !== $json) {
        throw new LogicException('A campaign brought back from its export is another one.');
    }
});
$config->setMaxLen(600);
