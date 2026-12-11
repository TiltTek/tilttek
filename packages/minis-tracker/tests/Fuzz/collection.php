<?php

declare(strict_types=1);

/*
 * The fuzz target of a collection of miniatures, run by `phil-dev fuzz`. Each group of three bytes adds a miniature,
 * moves models, links, shares, adds or removes a photo, or removes a miniature, as its owner or as another member. Any
 * input gives results or the library's own exception, never another error, and the collection keeps its promises: a
 * miniature always counts as many models as it holds, nobody else changes it, another member sees only what is shared,
 * and the history adds up to where the models stand.
 */
use Tilttek\MinisTracker\Exception\MinisExceptionInterface;
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\MinisTracker;
use Tilttek\MinisTracker\Photo;
use Tilttek\MinisTracker\Stage;
use Tilttek\MinisTracker\Store\InMemoryMinisStore;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $store = new InMemoryMinisStore();
    $tracker = new MinisTracker($store);
    $members = ['ana', 'bob'];
    $stages = Stage::cases();
    $on = new DateTimeImmutable('2026-12-01');
    $since = new DateTimeImmutable('2026-01-01');
    $until = new DateTimeImmutable('2027-01-01');

    foreach (str_split($input, 3) as $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $member = $members[$b % 2];
        $miniature = 'm'.($c % 4);
        $before = $store->miniature($miniature);

        try {
            match ($a % 7) {
                0 => $tracker->add(new Miniature($miniature, $member, 'Box', 1 + $b % 12, $on, shared: 0 === $c % 3)),
                1, 2 => $tracker->move($miniature, $stages[$b % 5], $stages[$c % 5], $a % 6, $on, $member),
                3 => $tracker->link($miniature, 0 === $b % 3 ? null : 'army', 0 === $c % 2 ? [] : ['r1', 'r'.($b % 3)], $member),
                4 => $tracker->share($miniature, 0 === $b % 2, $member),
                5 => 0 === $b % 3 ? $tracker->removePhoto('p'.($c % 6), $member) : $tracker->addPhoto(new Photo('p'.($c % 6), $miniature, $stages[$a % 5], 'photos/p.jpg', 'Ana', $on), $member),
                default => $tracker->remove($miniature, $member),
            };
        } catch (MinisExceptionInterface) {
            if ($before !== $store->miniature($miniature)) {
                throw new LogicException('A refused change wrote the miniature.');
            }

            continue;
        }

        $after = $store->miniature($miniature);

        if ($before instanceof Miniature && $after instanceof Miniature && $after !== $before && $after->owner !== $member) {
            throw new LogicException('A member changed a miniature that is not theirs.');
        }

        foreach ($members as $owner) {
            $standing = [];

            foreach ($tracker->collection($owner, $owner) as $kept) {
                if ($kept->progress->total !== $kept->quantity) {
                    throw new LogicException('A miniature lost count of its models.');
                }

                $standing[$kept->id] = $kept->progress->counts;
            }

            foreach ($tracker->collection($owner, 'ana' === $owner ? 'bob' : 'ana') as $seen) {
                if (!$seen->shared) {
                    throw new LogicException('Another member sees a miniature that is not shared.');
                }
            }

            $replayed = [];

            foreach ($tracker->history($owner, $since, $until, $owner) as $change) {
                $replayed[$change->miniature.':'.$change->to->value] = ($replayed[$change->miniature.':'.$change->to->value] ?? 0) + $change->models;
                $replayed[$change->miniature.':'.$change->from->value] = ($replayed[$change->miniature.':'.$change->from->value] ?? 0) - $change->models;
            }

            foreach ($standing as $id => $counts) {
                foreach ($counts as $stage => $count) {
                    $expected = ($replayed[$id.':'.$stage] ?? 0) + ('unassembled' === $stage ? $store->miniature($id)->quantity ?? 0 : 0);

                    if ($expected !== $count) {
                        throw new LogicException('The history does not add up to where the models stand.');
                    }
                }
            }
        }
    }
});
