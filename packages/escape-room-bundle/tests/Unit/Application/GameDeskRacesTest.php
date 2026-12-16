<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Unit\Application;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\EscapeRoom\GameOutcome;
use Tilttek\EscapeRoomBundle\Application\Exception\DeskRefused;
use Tilttek\EscapeRoomBundle\Application\GameDesk;
use Tilttek\EscapeRoomBundle\Application\StoredGame;
use Tilttek\EscapeRoomBundle\Tests\Unit\Fixture\Desk;
use Tilttek\EscapeRoomBundle\Tests\Unit\Fixture\RacingGames;

/**
 * Two moves on the same game at once: the one that writes second read the game before the first wrote it, and must
 * not write over it — audit T-16, T-22 and T-54.
 */
#[CoversClass(GameDesk::class)]
#[CoversClass(DeskRefused::class)]
final class GameDeskRacesTest extends TestCase
{
    private RacingGames $games;

    private Desk $kit;

    private ResourceReference $team;

    protected function setUp(): void
    {
        $this->games = new RacingGames();
        $this->kit = new Desk($this->games);
        $this->team = ResourceReference::of('team', 'owls');
        $this->kit->desk->start('g-1', 'cell', $this->team);
    }

    public function testAnEscapeReadBeforeAWithdrawalDoesNotPublishTheResult(): void
    {
        $this->kit->desk->consent('g-1', true);
        $this->games->meanwhile = fn (): StoredGame => $this->kit->desk->consent('g-1', false);

        try {
            $this->kit->desk->guess('g-1', 'door', 'key');
            self::fail('The escape read before the withdrawal was written.');
        } catch (DeskRefused $deskRefused) {
            self::assertSame('The game "g-1" moved meanwhile; read it again before playing.', $deskRefused->getMessage());
        }

        self::assertFalse($this->kit->desk->game('g-1')->game->public);
        self::assertSame([], $this->kit->results->ofTeam($this->team));
        self::assertSame(['g-1:start', 'g-1:consent', 'g-1:consent'], $this->kit->publisher->moves);

        self::assertTrue($this->kit->desk->guess('g-1', 'door', 'key')->escaped());
        self::assertFalse($this->kit->results->ofTeam($this->team)['g-1']->public);
        self::assertSame([], $this->kit->desk->leaderboard('cell'));
    }

    public function testAConsentReadBeforeAnotherIsRefused(): void
    {
        $this->kit->desk->guess('g-1', 'door', 'key');
        $this->games->meanwhile = fn (): StoredGame => $this->kit->desk->consent('g-1', false);

        try {
            $this->kit->desk->consent('g-1', true);
            self::fail('The consent read before the withdrawal was written.');
        } catch (DeskRefused) {
        }

        self::assertFalse($this->kit->desk->game('g-1')->game->public);
        self::assertSame([], $this->kit->desk->leaderboard('cell'));
        self::assertSame(2, $this->kit->desk->game('g-1')->revision);
    }

    public function testAConsentReadBeforeAnErasureBringsNothingBack(): void
    {
        $this->kit->desk->guess('g-1', 'door', 'key');
        $this->games->meanwhile = function (): void {
            $this->games->forget('g-1');
            $this->kit->results->forgetTeam($this->team);
        };

        try {
            $this->kit->desk->consent('g-1', true);
            self::fail('The consent read before the erasure was written.');
        } catch (DeskRefused) {
        }

        self::assertNull($this->games->find('g-1'));
        self::assertSame([], $this->kit->results->ofTeam($this->team));
        self::assertSame([], $this->kit->desk->leaderboard('cell'));
    }

    public function testAHintReadBeforeAnotherMoveIsNeitherWrittenNorShown(): void
    {
        $this->kit->desk->start('g-2', 'crypt', $this->team);
        $this->games->meanwhile = fn (): StoredGame => $this->kit->desk->consent('g-2', true);

        try {
            $this->kit->desk->pushHint('g-2', 'candle', ResourceReference::of('member', '3'));
            self::fail('The hint read before the consent was written.');
        } catch (DeskRefused) {
        }

        self::assertNull($this->kit->desk->screen('g-2'));
        self::assertSame([], $this->kit->desk->game('g-2')->game->progress->hints());
        self::assertSame(['g-1:start', 'g-2:start', 'g-2:consent'], $this->kit->publisher->moves);
    }

    public function testAnExpiryPlaysTheEndAgainOnTheGameAsWritten(): void
    {
        $this->kit->desk->consent('g-1', true);
        $this->kit->clock->sleep(60);

        $this->games->meanwhile = fn (): StoredGame => $this->kit->desk->consent('g-1', false);

        self::assertTrue($this->kit->desk->expire('g-1'));

        $game = $this->kit->desk->game('g-1');
        self::assertSame(GameOutcome::TimeUp, $game->game->outcome);
        self::assertFalse($game->game->public);
        self::assertSame(3, $game->revision);
        self::assertSame(['g-1:start', 'g-1:consent', 'g-1:consent', 'g-1:finish'], $this->kit->publisher->moves);
        self::assertSame([], $this->kit->games->due(new DateTimeImmutable('2027-01-01 UTC'), 10));
    }

    public function testAnExpiryLeavesAGameEndedMeanwhile(): void
    {
        $this->kit->clock->sleep(60);
        $this->games->meanwhile = fn (): StoredGame => $this->kit->desk->abandon('g-1');

        self::assertFalse($this->kit->desk->expire('g-1'));
        self::assertSame(GameOutcome::Abandoned, $this->kit->desk->game('g-1')->game->outcome);
        self::assertSame(['g-1:start', 'g-1:finish'], $this->kit->publisher->moves);
    }

    public function testAnExpiryThatKeepsLosingIsRefused(): void
    {
        $this->kit->clock->sleep(60);
        $raced = 0;
        $race = function () use (&$race, &$raced): void {
            ++$raced;
            $this->kit->desk->consent('g-1', 1 === $raced % 2);
            $this->games->meanwhile = $race;
        };
        $this->games->meanwhile = $race;

        try {
            $this->kit->desk->expire('g-1');
            self::fail('The expiry kept writing over the games that moved.');
        } catch (DeskRefused) {
        }

        self::assertSame(3, $raced);
        self::assertFalse($this->kit->desk->game('g-1')->game->over());
        self::assertSame(['g-1:start', 'g-1:consent', 'g-1:consent', 'g-1:consent'], $this->kit->publisher->moves);
    }
}
