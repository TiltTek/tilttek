<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Tests\Unit;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\PlayerHandbook\Audience;
use Tilttek\PlayerHandbook\Change;
use Tilttek\PlayerHandbook\ChangeKind;
use Tilttek\PlayerHandbook\Edition;
use Tilttek\PlayerHandbook\Exception\HandbookConflict;
use Tilttek\PlayerHandbook\Exception\HandbookNotFound;
use Tilttek\PlayerHandbook\Exception\InvalidHandbook;
use Tilttek\PlayerHandbook\PlayerHandbook;
use Tilttek\PlayerHandbook\Section;
use Tilttek\PlayerHandbook\SectionKind;
use Tilttek\PlayerHandbook\Store\InMemoryHandbookStore;

#[CoversClass(PlayerHandbook::class)]
#[CoversClass(InMemoryHandbookStore::class)]
#[CoversClass(HandbookConflict::class)]
#[CoversClass(HandbookNotFound::class)]
final class PlayerHandbookTest extends TestCase
{
    private InMemoryHandbookStore $store;

    private PlayerHandbook $handbook;

    private DateTimeImmutable $at;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryHandbookStore();
        $this->handbook = new PlayerHandbook($this->store);
        $this->at = new DateTimeImmutable('2026-12-11 20:00');
    }

    public function testEditionsAreNumberedInTurn(): void
    {
        $first = $this->handbook->publish('c', [$this->section('a')], 'gm', $this->at, 'First');

        self::assertSame(['c', 1, 'gm', $this->at, 'First'], [$first->campaign, $first->number, $first->publishedBy, $first->publishedAt, $first->note]);
        self::assertSame($first, $this->store->edition('c', 1));

        $second = $this->handbook->publish('c', [$this->section('a'), $this->section('b')], 'gm2', $this->at);
        self::assertSame(2, $second->number);
        self::assertNull($second->note);
        self::assertSame($second, $this->handbook->edition('c'));
        self::assertSame($first, $this->handbook->edition('c', 1));
        self::assertSame(1, $this->handbook->publish('d', [$this->section('a')], 'gm', $this->at)->number);
    }

    public function testAnEditionChangesSomethingAndComesLater(): void
    {
        $this->handbook->publish('c', [$this->section('a')], 'gm', $this->at);

        $this->fails(fn (): Edition => $this->handbook->publish('c', [$this->section('a')], 'gm', $this->at->modify('+1 day'), 'Same'), HandbookConflict::class, 'Nothing changed since edition 1.');
        $this->fails(fn (): Edition => $this->handbook->publish('c', [$this->section('b')], 'gm', $this->at->modify('-1 second')), InvalidHandbook::class, 'An edition is published after edition 1, never before it.');
        $this->fails(fn (): Edition => $this->handbook->publish('c', [], 'gm', $this->at), InvalidHandbook::class, 'The sections of an edition is between 1 and 200.');
        self::assertNull($this->store->edition('c', 2));

        self::assertSame(2, $this->handbook->publish('c', [$this->section('a', Audience::gameMaster())], 'gm', $this->at)->number);
    }

    public function testAnEditionNeverSkipsAnotherWritersOne(): void
    {
        $this->store->saveEdition(new Edition('c', 1, [$this->section('a')], 'gm', $this->at));

        $this->fails(function (): void { $this->store->saveEdition(new Edition('c', 1, [$this->section('b')], 'gm', $this->at)); }, HandbookConflict::class, 'The handbook of the campaign "c" has a newer edition: reload it and try again.');
        $this->fails(function (): void { $this->store->saveEdition(new Edition('c', 3, [$this->section('b')], 'gm', $this->at)); }, HandbookConflict::class, 'The handbook of the campaign "c" has a newer edition: reload it and try again.');
        $this->fails(function (): void { $this->store->saveEdition(new Edition('d', 2, [$this->section('b')], 'gm', $this->at)); }, HandbookConflict::class, 'The handbook of the campaign "d" has a newer edition: reload it and try again.');
        self::assertNull($this->store->latest('d'));
        self::assertSame('a', $this->store->latest('c')?->sections[0]->key);
    }

    public function testAHandbookNotPublishedIsNotFound(): void
    {
        $this->fails(fn (): Edition => $this->handbook->edition('c'), HandbookNotFound::class, 'The campaign "c" has no handbook yet.');
        $this->fails(fn (): Edition => $this->handbook->edition('c', 1), HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 1.');

        $this->handbook->publish('c', [$this->section('a')], 'gm', $this->at);
        $this->fails(fn (): Edition => $this->handbook->edition('c', 2), HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 2.');
        $this->fails(fn (): Edition => $this->handbook->edition('c', 0), HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 0.');
    }

    public function testAPlayerReadsWhatIsMeantForThem(): void
    {
        $this->handbook->publish('c', [$this->section('open'), $this->section('secret', Audience::gameMaster()), $this->section('ana', Audience::players(['ana']))], 'gm', $this->at);
        $this->handbook->publish('c', [$this->section('open'), $this->section('ana', Audience::players(['ana', 'bob']))], 'gm', $this->at);

        $view = $this->handbook->readFor('c', 'bob');
        self::assertSame(2, $view->edition);
        self::assertSame(['open', 'ana'], array_map(static fn (Section $section): string => $section->key, $view->sections));
        self::assertSame(['open'], array_map(static fn (Section $section): string => $section->key, $this->handbook->readFor('c', 'bob', 1)->sections));
        self::assertNull($this->handbook->lastRead('c', 'bob'));

        $this->fails(fn (): mixed => $this->handbook->readFor('c', 'bob', 3), HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 3.');
        $this->fails(fn (): mixed => $this->handbook->readFor('c', 'b@b'), InvalidHandbook::class, 'The identifier of a player is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    public function testAPlayerSeesWhatChangedSinceTheirLastRead(): void
    {
        $this->handbook->publish('c', [$this->section('a'), $this->section('b')], 'gm', $this->at);

        $first = $this->handbook->changesFor('c', 'ana');
        self::assertNull($first->since);
        self::assertEquals([new Change(ChangeKind::Added, 'a', 'T'), new Change(ChangeKind::Added, 'b', 'T')], $first->changes);

        $this->handbook->markRead('c', 'ana', 1);
        self::assertSame(1, $this->handbook->lastRead('c', 'ana'));
        self::assertTrue($this->handbook->changesFor('c', 'ana')->isEmpty());

        $this->handbook->publish('c', [$this->section('a', title: 'New title'), $this->section('c')], 'gm', $this->at);
        $this->handbook->publish('c', [$this->section('a', title: 'New title'), $this->section('c'), $this->section('d', Audience::gameMaster())], 'gm', $this->at);

        $changes = $this->handbook->changesFor('c', 'ana');
        self::assertSame([1, 3], [$changes->since, $changes->edition]);
        self::assertEquals([new Change(ChangeKind::Revised, 'a', 'New title'), new Change(ChangeKind::Added, 'c', 'T'), new Change(ChangeKind::Removed, 'b', 'T')], $changes->changes);
        self::assertTrue($this->handbook->changesFor('c', 'ana', 2)->isEmpty());
        self::assertSame(2, $this->handbook->changesFor('c', 'ana', 2)->since);
        self::assertSame(3, $this->handbook->changesFor('c', 'bob', 3)->since);

        $this->handbook->markRead('c', 'ana', 3);
        $this->handbook->markRead('c', 'ana', 2);
        self::assertSame(3, $this->handbook->lastRead('c', 'ana'));
        self::assertTrue($this->handbook->changesFor('c', 'ana')->isEmpty());

        $this->fails(fn (): mixed => $this->handbook->changesFor('c', 'ana', 4), HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 4.');
        $this->fails(fn (): mixed => $this->handbook->changesFor('d', 'ana'), HandbookNotFound::class, 'The campaign "d" has no handbook yet.');
    }

    public function testALinkLeadsToASectionThePlayerMayStillRead(): void
    {
        $open = $this->section('rest');
        $revised = $this->section('rest', title: 'Resting');
        $this->handbook->publish('c', [$open, $this->section('cult', Audience::players(['ana']))], 'gm', $this->at);
        $this->handbook->publish('c', [$revised, $this->section('cult', Audience::gameMaster())], 'gm', $this->at);

        self::assertSame($revised, $this->handbook->sectionFor('c', 'bob', 'rest'));
        self::assertSame($open, $this->handbook->sectionFor('c', 'bob', 'rest', 1));
        self::assertSame('cult', $this->handbook->sectionFor('c', 'ana', 'cult', 1)->key);

        $refusal = 'The handbook of the campaign "c" has no such section for this player.';
        $this->fails(fn (): Section => $this->handbook->sectionFor('c', 'ana', 'cult'), HandbookNotFound::class, $refusal);
        $this->fails(fn (): Section => $this->handbook->sectionFor('c', 'bob', 'cult', 1), HandbookNotFound::class, $refusal);
        $this->fails(fn (): Section => $this->handbook->sectionFor('c', 'bob', 'none'), HandbookNotFound::class, $refusal);
        $this->fails(fn (): Section => $this->handbook->sectionFor('c', 'bob', 'rest', 3), HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 3.');
        $this->fails(fn (): Section => $this->handbook->sectionFor('c', 'a b', 'rest'), InvalidHandbook::class, 'The identifier of a player is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    public function testAReadIsMarkedOnAnEditionThatExists(): void
    {
        $this->handbook->publish('c', [$this->section('a')], 'gm', $this->at);

        $this->fails(function (): void { $this->handbook->markRead('c', 'ana', 2); }, HandbookNotFound::class, 'The handbook of the campaign "c" has no edition 2.');
        $this->fails(function (): void { $this->handbook->markRead('c', 'a b', 1); }, InvalidHandbook::class, 'The identifier of a player is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        self::assertNull($this->store->lastRead('c', 'ana'));
        self::assertNull($this->store->lastRead('c', 'a b'));

        $this->handbook->markRead('c', 'ana', 1);
        $this->handbook->markRead('c', 'bob', 1);
        self::assertSame(1, $this->store->lastRead('c', 'ana'));
        self::assertNull($this->store->lastRead('d', 'ana'));

        $this->handbook->forget('c', 'ana');
        self::assertNull($this->handbook->lastRead('c', 'ana'));
        self::assertSame(1, $this->handbook->lastRead('c', 'bob'));
        self::assertCount(1, $this->handbook->changesFor('c', 'ana')->changes);
    }

    private function section(string $key, ?Audience $audience = null, string $title = 'T'): Section
    {
        return new Section($key, SectionKind::HouseRules, $title, 'Body', $audience ?? Audience::everyone());
    }

    /**
     * @param Closure(): mixed        $action
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $action, string $class, string $message): void
    {
        try {
            $action();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
