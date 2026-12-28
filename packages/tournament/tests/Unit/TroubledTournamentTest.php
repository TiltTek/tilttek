<?php

declare(strict_types=1);

namespace Tilttek\Tournament\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Tournament\Exception\RoundRefused;
use Tilttek\Tournament\Outcome;
use Tilttek\Tournament\Pairing;
use Tilttek\Tournament\Progress;
use Tilttek\Tournament\Result;
use Tilttek\Tournament\Round;
use Tilttek\Tournament\Stage;
use Tilttek\Tournament\Store\InMemoryTournamentStore;
use Tilttek\Tournament\Tournament;
use Tilttek\Tournament\Tournaments;

/**
 * Tournaments drawn at random — a Swiss stage or pools, then a bracket — with withdrawals, corrections and sides swapped
 * along the way.
 */
#[CoversClass(Tournaments::class)]
#[CoversClass(Progress::class)]
final class TroubledTournamentTest extends TestCase
{
    /**
     * @return iterable<string, array{int}>
     */
    public static function draws(): iterable
    {
        foreach (range(1, 60) as $draw) {
            yield \sprintf('draw %d', $draw) => [$draw];
        }
    }

    #[DataProvider('draws')]
    public function testATournamentEndsWithAChampionOfItsFinal(int $draw): void
    {
        $random = new Randomizer(new Mt19937($draw));
        $service = $this->started($random, $draw);
        $entrants = null;

        for ($guard = 0; !$service->get('cup')->isOver(); ++$guard) {
            self::assertLessThan(40, $guard, 'The tournament never ends.');
            $this->playNextRound($service, $random);

            $entrants ??= $service->get('cup')->entrants['cut'] ?? null;
            self::assertSame($entrants, $service->get('cup')->entrants['cut'] ?? null, 'The participants of a stage begun never change.');
        }

        $bracket = $service->bracket('cup');
        $champion = $bracket->champion();
        self::assertSame($champion, $service->get('cup')->podium[0] ?? null);

        if (null !== $champion) {
            $final = $bracket->state($bracket->bracket->final()->id);
            self::assertContains($champion, [$final?->first, $final?->second]);
            self::assertContains($champion, $entrants ?? $service->standings('cup', 'cut')->participants());
        }

        foreach ($service->get('cup')->roundsOf('cut') as $round) {
            foreach ($round->pairings as $pairing) {
                if (null !== $pairing->second) {
                    $match = $bracket->state($pairing->table);
                    self::assertSame([$pairing->first, $pairing->second], [$match?->first, $match?->second], 'The bracket shows the tables published.');
                }
            }
        }
    }

    private function started(Randomizer $random, int $draw): Tournaments
    {
        $pools = $random->getInt(1, 3);
        $participants = array_map(static fn (int $number): string => \sprintf('p%02d', $number), range(1, $random->getInt(2 * $pools + 2, 14)));
        $first = 1 === $pools ? Stage::swiss('open', 3, $random->getInt(2, 4)) : Stage::roundRobin('open', $pools, qualifiers: 2);

        $service = new Tournaments(new InMemoryTournamentStore());
        $service->start(new Tournament('cup', 'seed-'.$draw, $participants, [$first, Stage::singleElimination('cut')]));

        return $service;
    }

    private function playNextRound(Tournaments $service, Randomizer $random): void
    {
        $prepared = $service->prepareRound('cup');
        $swap = static fn (Pairing $pairing): Pairing => null !== $pairing->second && 1 === $random->getInt(0, 1)
            ? new Pairing($pairing->table, $pairing->second, $pairing->first, pool: $pairing->pool)
            : $pairing;
        $round = $service->publishRound('cup', new Round($prepared->stage, $prepared->number, array_map($swap, $prepared->pairings)));

        // A correction may give a bye an opponent: the table is then to play.
        while (null !== $key = $this->tableToPlay($service, \count($service->get('cup')->rounds) - 1)) {
            $this->withdrawSomeone($service, $random);
            $service->record('cup', $key, $this->drawnResult($random, 'open' === $round->stage), 'org');
            $this->correctSomething($service, $random);
        }
    }

    private function tableToPlay(Tournaments $service, int $place): ?string
    {
        $state = $service->get('cup');
        $round = $state->rounds[$place];

        foreach ($round->pairings as $pairing) {
            $key = $round->key($pairing->table);

            if (null !== $pairing->second && !isset($state->results[$key])) {
                return $key;
            }
        }

        return null;
    }

    private function withdrawSomeone(Tournaments $service, Randomizer $random): void
    {
        $state = $service->get('cup');
        $left = array_values(array_diff($state->order, $state->withdrawn));

        if ([] !== $left && 0 === $random->getInt(0, 9)) {
            $service->withdraw('cup', $left[$random->getInt(0, \count($left) - 1)]);
        }
    }

    /**
     * Corrects a table drawn at random; one whose winner played the next match already is refused, and nothing is kept.
     */
    private function correctSomething(Tournaments $service, Randomizer $random): void
    {
        $before = $service->get('cup');
        $keys = array_keys($before->results);

        if ([] === $keys || 0 !== $random->getInt(0, 3)) {
            return;
        }

        $key = $keys[$random->getInt(0, \count($keys) - 1)];

        try {
            $service->correct('cup', $key, $this->drawnResult($random, str_starts_with($key, 'open')), 'org');
        } catch (RoundRefused) {
            self::assertSame($before, $service->get('cup'));
        }
    }

    private function drawnResult(Randomizer $random, bool $draws): Result
    {
        return match ($random->getInt(0, $draws ? 5 : 4)) {
            0, 1 => Result::firstWins(),
            2, 3 => Result::secondWins(),
            4 => new Result(Outcome::BothForfeit),
            default => Result::draw(),
        };
    }
}
