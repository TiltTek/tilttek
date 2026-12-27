<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Application;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Exception\PlayNotFound;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Site;

/**
 * A play of the club that `ada` logged with `bob`, who confirmed, `cleo`, who has not answered, and `dan`, who declined.
 */
#[CoversClass(PlayReader::class)]
final class PlayReaderTest extends TestCase
{
    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        $this->site = new Site(Database::sqlite());
        $this->site->play(with: ['bob', 'cleo', 'dan'], group: 'club');
        $this->site->log->confirm('one', 'bob');
        $this->site->log->decline('one', 'dan');
        $this->site->access->groups = ['eve' => ['club' => 'The Club'], 'fay' => ['others' => 'Others']];
    }

    public function testASeatNotConfirmedIsNamedToItsMemberAndToWhoLoggedThePlay(): void
    {
        foreach ([
            'ada' => ['ada', 'bob', 'cleo', null, null],
            'bob' => ['ada', 'bob', null, null, null],
            'cleo' => ['ada', 'bob', 'cleo', null, null],
            'dan' => ['ada', 'bob', null, null, null],
            'eve' => ['ada', 'bob', null, null, null],
        ] as $viewer => $names) {
            self::assertSame($names, $this->names($this->site->reader->play('one', $viewer)), $viewer);
            self::assertSame($names, $this->names($this->site->reader->page(PlayQuery::ofGroup('club'), $viewer, 0, 5)[0]), $viewer);
        }
    }

    public function testAPlayThatMayNotBeReadIsNotFoundAsOneThatDoesNotExist(): void
    {
        $this->site->play('alone');

        self::assertSame(['No play has the identifier one.', 'No play has the identifier one.', 'No play has the identifier alone.', 'No play has the identifier gone.'], [
            $this->refusal(fn (): Play => $this->site->reader->play('one', 'fay')),
            $this->refusal(fn (): Play => $this->site->reader->play('one', 'zed')),
            $this->refusal(fn (): Play => $this->site->reader->play('alone', 'eve')),
            $this->refusal(fn (): Play => $this->site->reader->play('gone', 'ada')),
        ]);

        $this->expectException(InvalidPlay::class);
        $this->site->reader->play('not an identifier', 'ada');
    }

    public function testOnlyWhoLoggedThePlayGetsItWhole(): void
    {
        self::assertSame(['dan'], $this->site->reader->logged('one', 'ada')->declined);
        self::assertSame('No play has the identifier one.', $this->refusal(fn (): Play => $this->site->reader->logged('one', 'bob')));
    }

    public function testTheGroupsOfTheViewer(): void
    {
        self::assertSame([true, false, false, false], [$this->site->reader->readsGroup('club', 'eve'), $this->site->reader->readsGroup('club', 'fay'), $this->site->reader->readsGroup(null, 'eve'), $this->site->reader->readsGroup('club', 'zed')]);
    }

    public function testTheGamesLoggedLatelyOnceEach(): void
    {
        for ($number = 100; $number < 149; ++$number) {
            $this->site->play('play-'.$number, [], game: 'chess', at: '2027-03-12 20:00 UTC');
        }

        self::assertSame(['chess', 'azul'], $this->site->reader->recentGames('ada', 2));
        self::assertSame(['chess'], $this->site->reader->recentGames('ada', 1));
        self::assertSame([], $this->site->reader->recentGames('bob', 2));
        self::assertSame(50, $this->site->reader->count(PlayQuery::recordedBy('ada')));

        // The game of a play before the last fifty is no longer recent.
        $this->site->play('play-149', [], game: 'chess', at: '2027-03-12 20:00 UTC');
        self::assertSame(['chess'], $this->site->reader->recentGames('ada', 2));
    }

    /**
     * @return list<?string>
     */
    private function names(Play $play): array
    {
        return array_map(static fn (Seat $seat): ?string => $seat->member, $play->seats);
    }

    /**
     * @param Closure(): Play $read
     */
    private function refusal(Closure $read): string
    {
        try {
            $read();
        } catch (PlayNotFound $playNotFound) {
            return $playNotFound->getMessage();
        }

        return 'It is read.';
    }
}
