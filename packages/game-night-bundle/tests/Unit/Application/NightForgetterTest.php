<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Application;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Tilttek\GameNight\Event\SeatOffered;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\NightForgetter;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;

#[CoversClass(NightForgetter::class)]
final class NightForgetterTest extends TestCase
{
    use ClockSensitiveTrait;

    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        self::mockTime();
        $this->site = new Site(Database::sqlite());
    }

    public function testAPlaceFreedAtANightToComeGoesToTheFirstInLine(): void
    {
        $this->site->night(members: ['ada', 'bob', 'cleo', 'dan']);
        $this->site->nights->propose('one', ['azul', 'chess']);
        $this->site->nights->vote('one', 'ada', 'azul');
        $this->site->nights->vote('one', 'bob', 'chess');

        self::assertSame(1, $this->site->forgetter->forget('ada'));
        self::assertSame(['+bob', '+cleo', 'dan'], $this->site->members());
        self::assertEquals([new SeatOffered('one', 'cleo')], $this->site->listener->events);
        self::assertSame(['bob' => 'chess'], $this->site->nights->get('one')->ballots);

        // One who waits leaves the line, and nobody is told.
        $this->site->listener->events = [];
        self::assertSame([1, ['+bob', '+cleo'], []], [$this->site->forgetter->forget('dan'), $this->site->members(), $this->site->listener->events]);
        self::assertSame([0, 0, 0], [$this->site->forgetter->forget('ada'), $this->site->forgetter->forget('dan'), $this->site->forgetter->forget('zed')]);
    }

    public function testAPastOrACancelledNightLosesThemInSilence(): void
    {
        $this->site->night(members: ['ada', 'bob', 'cleo']);
        $this->site->nights->propose('one', ['azul']);
        $this->site->nights->vote('one', 'ada', 'azul');
        $this->site->nights->vote('one', 'cleo', 'azul');
        $this->site->night('two', ['ada', 'bob', 'cleo'], at: '2027-03-21 19:00 UTC');
        $this->site->nights->cancel('two');
        $this->site->listener->events = [];
        // The very moment it starts.
        $this->site->clock->modify('2027-03-20 19:00 UTC');

        self::assertSame([2, []], [$this->site->forgetter->forget('ada'), $this->site->listener->events]);
        self::assertSame([['+bob', 'cleo'], ['+bob', 'cleo']], [$this->site->members(), $this->site->members('two')]);
        self::assertSame([['cleo' => 'azul'], ['azul']], [$this->site->nights->get('one')->ballots, $this->site->nights->get('one')->candidates]);
        self::assertSame(NightStatus::Cancelled, $this->site->nights->get('two')->status);
    }

    public function testWhoHostsLeadsAndComesIsNowhereAfter(): void
    {
        $before = $this->site->night(members: ['hal', 'ada', 'bob']);
        $this->site->nights->addTable('one', new Table('first', 2, 'azul', 'hal'));
        $this->site->nights->addTable('one', new Table('second', 1, 'chess', 'ivy'));
        $this->site->nights->seat('one', 'hal', 'first');
        $this->site->nights->seat('one', 'ada', 'second');

        self::assertSame(1, $this->site->forgetter->forget('hal'));
        $night = $this->site->nights->get('one');
        self::assertSame([NightForgetter::NOBODY, 'club', NightStatus::Published], [$night->host, $night->venue, $night->status]);
        self::assertEquals([$before->startsAt, $before->endsAt], [$night->startsAt, $night->endsAt]);
        self::assertEquals([new Table('first', 2, 'azul'), new Table('second', 1, 'chess', 'ivy')], $night->tables);
        self::assertSame(['+ada', '+bob'], $this->site->members());
        self::assertSame('second', $night->registration('ada')?->table);
        self::assertSame(0, $this->site->rows->count(NightQuery::naming('hal')));
    }

    public function testADraftLosesItsHost(): void
    {
        $night = $this->site->night();
        $this->site->nights->plan('draft', $night->startsAt, $night->endsAt, 'club', 'ivy');

        self::assertSame(1, $this->site->forgetter->forget('ivy'));
        self::assertSame([NightForgetter::NOBODY, NightStatus::Draft], [$this->site->nights->get('draft')->host, $this->site->nights->get('draft')->status]);
        // Nobody asks to be nobody.
        self::assertSame(0, $this->site->forgetter->forget(NightForgetter::NOBODY));
    }

    public function testMoreNightsThanABatch(): void
    {
        for ($number = 0; $number < 53; ++$number) {
            $this->site->night('night-'.$number, ['ada', 'bob']);
        }

        self::assertSame([53, 0], [$this->site->forgetter->forget('ada'), $this->site->rows->count(NightQuery::naming('ada'))]);
        self::assertSame(53, $this->site->rows->count(NightQuery::naming('bob')));
    }

    public function testANightThatChangesMeanwhileIsTriedAgain(): void
    {
        $this->site->night(members: ['ada', 'bob']);
        $this->site->nights->addTable('one', new Table('first', 2, 'azul', 'ada'));

        $rows = $this->site->rows;
        $vote = static function () use ($rows): void {
            $rows->save($rows->night('one')->registered('member-'.$rows->night('one')->version));
        };
        // Once before the withdrawal, then between it and the removal of the leader.
        $this->site->store->before = [$vote, static function (): void {}, $vote];

        self::assertSame(1, $this->site->forgetter->forget('ada'));
        self::assertSame([], $this->site->store->before);
        self::assertSame(0, $rows->count(NightQuery::naming('ada')));
        self::assertCount(3, $rows->night('one')->registrations);
    }

    public function testANightRemovedMeanwhileIsStepped(): void
    {
        $this->site->night(members: ['ada']);
        $this->site->night('two', ['ada'], at: '2027-03-19 19:00 UTC');

        $rows = $this->site->rows;
        $this->site->store->before = [static function () use ($rows): void {
            $rows->delete($rows->night('one'));
        }];

        self::assertSame(2, $this->site->forgetter->forget('ada'));
        self::assertSame([], $this->site->members('two'));
    }

    /**
     * The night starts, so that the withdrawal is refused, and is removed before it is read again.
     */
    public function testANightThatStartsThenGoesMeanwhileIsForgotten(): void
    {
        foreach ([1, 2, 3] as $last) {
            $site = new Site(Database::sqlite());
            $night = $site->night(members: ['ada']);
            $read = 0;
            $site->store->reads = static function () use ($site, $night, $last, &$read): void {
                ++$read;

                if ($last - 1 === $read) {
                    $site->clock->modify('2027-03-20 20:00 UTC');
                } elseif ($last === $read) {
                    $site->rows->delete($night);
                }
            };

            self::assertSame(1, $site->forgetter->forget('ada'));
            self::assertSame(0, $site->rows->count(NightQuery::naming('ada')));
        }
    }

    public function testTheSignUpsThatStayAreAList(): void
    {
        $this->site->night(members: ['ada', 'bob']);
        $this->site->clock->modify('2027-03-20 20:00 UTC');

        $saved = null;
        $this->site->store->before = [static function (GameNight $night) use (&$saved): void {
            $saved = $night;
        }];
        $this->site->forgetter->forget('ada');

        self::assertInstanceOf(GameNight::class, $saved);
        self::assertSame([0], array_keys($saved->registrations));
    }

    /**
     * A database that folds the case, before its migration was made with the bundle.
     */
    public function testANightFoundUnderAnotherCaseIsLeftAsItIs(): void
    {
        $night = $this->site->night(members: ['Ada']);
        $own = $this->site->night('two', ['ada'], at: '2027-03-19 19:00 UTC');
        $catalog = new class($night, $own) implements NightCatalog {
            /** @var list<GameNight> */
            public array $nights;

            /** @var list<int> */
            public array $offsets = [];

            public function __construct(GameNight ...$nights)
            {
                $this->nights = array_values($nights);
            }

            public function page(NightQuery $query, int $offset, int $limit): array
            {
                $this->offsets[] = $offset;

                return \array_slice([] === \array_slice($this->offsets, 1) ? $this->nights : [$this->nights[0]], $offset, $limit);
            }

            public function count(NightQuery $query): int
            {
                return 1;
            }

            public function delete(GameNight $night): void
            {
            }
        };

        self::assertSame(1, new NightForgetter($this->site->nights, $this->site->store, $catalog)->forget('ada'));
        self::assertSame([[0, 1], ['+Ada'], []], [$catalog->offsets, $this->site->members(), $this->site->members('two')]);
    }

    public function testAnAddressIsNoMember(): void
    {
        $this->expectException(InvalidNight::class);

        $this->site->forgetter->forget('ada@example.com');
    }
}
