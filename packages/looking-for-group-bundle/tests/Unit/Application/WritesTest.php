<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Application;

use Closure;
use Phil\Listings\Exception\ResponseRefused;
use Phil\Listings\ListingId;
use Phil\Listings\Location;
use Phil\Listings\MemberId;
use Phil\Listings\Refusal;
use Phil\Listings\ResponseId;
use Phil\Listings\ResponseStatus;
use Phil\Listings\Title;
use Phil\MatchmakingBundle\Domain\Event\IntroductionEnded;
use Phil\MatchmakingBundle\Domain\Event\PartnersIntroduced;
use Phil\MatchmakingBundle\Domain\Exception\ParticipationRefused;
use Phil\MatchmakingBundle\Domain\Exception\UnknownListing;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\OnboardingAnswers;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;

/**
 * What stays when a write fails halfway: nothing with a unit of work, and without one never an application whose
 * message is lost.
 */
#[CoversClass(LookingForGroup::class)]
#[CoversClass(PostRecords::class)]
#[CoversClass(DbalUnitOfWork::class)]
#[UsesNamespace('Tilttek\LookingForGroupBundle')]
#[UsesNamespace('Tilttek\LookingForGroup')]
final class WritesTest extends TestCase
{
    public function testAMessageThatCannotBeKeptSendsNoResponse(): void
    {
        $site = Site::inMemory();
        $site->oneShot('T-1');
        $site->messages->savesBreak = true;

        self::assertSame('The store of messages is down.', $this->failure(static fn (): mixed => $site->apply('T-1', 'R-1'))->getMessage());
        self::assertSame([], $site->members->events);

        $site->messages->savesBreak = false;

        self::assertSame(ResponseStatus::Accepted, $site->apply('T-1', 'R-2')->status);
    }

    /**
     * @param class-string<Throwable> $refusal
     */
    #[DataProvider('refusals')]
    public function testARefusedApplicationLeavesNothing(string $listing, string $applicant, string $refusal): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $site->campaign('C-1');
            $site->members->refused = ['kid'];

            self::assertInstanceOf($refusal, $this->failure(static fn (): mixed => $site->apply($listing, 'R-1', $applicant)));
            self::assertNull($site->message('R-1'));
            self::assertSame([], $site->ledger->writtenBy(MemberId::of($applicant), RecordKind::Application, 10));
        }
    }

    /**
     * @return iterable<string, array{string, string, class-string<Throwable>}>
     */
    public static function refusals(): iterable
    {
        yield 'a member who may not take part' => ['C-1', 'kid', ParticipationRefused::class];
        yield 'the author of the post' => ['C-1', 'gm', ResponseRefused::class];
        yield 'a post that does not exist' => ['C-2', 'pl', UnknownListing::class];
    }

    public function testAnIdentifierThatHasAMessageIsRefusedAndTheMessageKept(): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $site->campaign('C-1');
            $site->apply('C-1', 'R-1', 'pl', 'The first.');

            $failure = $this->failure(static fn (): mixed => $site->apply('C-1', 'R-1', 'other', 'The second.'));

            self::assertInstanceOf(InvalidPost::class, $failure);
            self::assertSame('This response identifier is taken; an application takes a new one.', $failure->getMessage());
            self::assertSame('The first.', $site->message('R-1'));
            self::assertSame(['R-1'], $site->recordedApplicationsOf('pl'));
            self::assertSame([], $site->recordedApplicationsOf('other'));
        }
    }

    public function testOfTwoApplicationsAtTheSameInstantTheSecondLeavesTheFirstItsMessage(): void
    {
        $site = Site::inMemory(static fn (Site $site): mixed => $site->apply('C-1', 'R-1', 'first', 'The first.'));
        $site->campaign('C-1');

        self::assertInstanceOf(InvalidPost::class, $this->failure(static fn (): mixed => $site->apply('C-1', 'R-1', 'second', 'The second.')));
        self::assertSame('The first.', $site->message('R-1'));
        self::assertSame(['R-1'], $site->recordedApplicationsOf('first'));
        self::assertSame([], $site->recordedApplicationsOf('second'));
    }

    public function testTheIdentifierOfAnApplicationWhoseMessageIsGoneIsNotTakenAgain(): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $site->campaign('C-1');
            $site->lookingForGroup->withdraw($site->apply('C-1', 'R-1'));

            $failure = $this->failure(static fn (): mixed => $site->apply('C-1', 'R-1', 'other'));

            self::assertInstanceOf(ResponseRefused::class, $failure);
            self::assertSame(Refusal::IdentifierTaken, $failure->refusal);
            self::assertNull($site->message('R-1'));
        }
    }

    public function testAnIntroductionIsAnnouncedOnceItsMessageIsKept(): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $site->oneShot('T-1');
            $read = null;
            $site->members->listener = static function (object $event) use ($site, &$read): void {
                $read = $event instanceof PartnersIntroduced ? $site->message('R-1') : null;
            };
            $site->apply('T-1', 'R-1');

            self::assertSame('I played twice.', $read);
        }
    }

    public function testAListenerThatFailsLeavesTheMessageOfAnAcceptedResponseWithoutAUnitOfWork(): void
    {
        $site = Site::inMemory();
        $site->oneShot('T-1');
        $site->members->listener = static fn (object $event): never => throw new RuntimeException('The mail server is down.');

        self::assertSame('The mail server is down.', $this->failure(static fn (): mixed => $site->apply('T-1', 'R-1'))->getMessage());
        self::assertSame('I played twice.', $site->message('R-1'));
        self::assertSame(['R-1'], $site->recordedApplicationsOf('pl'));
    }

    public function testAListenerThatFailsUndoesTheApplicationThoughAnotherHasActedAlready(): void
    {
        $site = Site::onDoctrine();
        $site->oneShot('T-1');

        $before = $site->rows();
        $site->members->listener = static fn (object $event): never => throw new RuntimeException('The second listener fails.');

        self::assertSame('The second listener fails.', $this->failure(static fn (): mixed => $site->apply('T-1', 'R-1'))->getMessage());
        self::assertSame($before, $site->rows());
        self::assertInstanceOf(PartnersIntroduced::class, $site->members->events[0] ?? null);
    }

    public function testAListenerThatFailsUndoesAWithdrawalAndKeepsItsMessage(): void
    {
        $site = Site::onDoctrine();
        $site->oneShot('T-1');

        $response = $site->apply('T-1', 'R-1');
        $site->members->listener = static fn (object $event): never => throw new RuntimeException('Down.');

        self::assertSame('Down.', $this->failure(static fn (): mixed => $site->lookingForGroup->withdraw($response))->getMessage());
        self::assertSame('I played twice.', $site->message('R-1'));
    }

    /**
     * @param Closure(Site): mixed $write
     */
    #[DataProvider('writes')]
    public function testAWriteThatFailsHalfwayLeavesTheDatabaseAsItWas(Closure $write): void
    {
        $site = Site::onDoctrine();
        $site->campaign('C-1');

        $before = $site->rows();
        $criteria = $site->listings->get(ListingId::of('C-1'))?->criteria;
        $site->details->savesBreak = true;
        $site->messages->savesBreak = true;

        self::assertStringEndsWith('is down.', $this->failure(static fn (): mixed => $write($site))->getMessage());
        self::assertSame($before, $site->rows());
        self::assertEquals($criteria, $site->listings->get(ListingId::of('C-1'))?->criteria);

        // In a transaction the application opened, a savepoint: its own writes stay.
        $connection = $site->connection();
        $connection->beginTransaction();
        $connection->executeStatement('CREATE TABLE kept (id INTEGER)');
        $connection->executeStatement('INSERT INTO kept (id) VALUES (1)');

        self::assertStringEndsWith('is down.', $this->failure(static fn (): mixed => $write($site))->getMessage());

        $connection->commit();

        self::assertSame(['kept' => 1] + $before, $site->rows());
    }

    /**
     * @return iterable<string, array{Closure(Site): mixed}>
     */
    public static function writes(): iterable
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['en'], Seats::of(2));

        yield 'post()' => [static fn (Site $site): mixed => $site->lookingForGroup->post(ListingId::of('T-2'), MemberId::of('gm'), Title::of('A table'), $details, Location::online())];
        yield 'edit()' => [static fn (Site $site): mixed => $site->lookingForGroup->edit(ListingId::of('C-1'), Title::of('A table'), $details, Location::online())];
        yield 'requestTable()' => [static fn (Site $site): mixed => $site->lookingForGroup->requestTable(ListingId::of('T-2'), MemberId::of('pl'), Title::of('A table, please'), new OnboardingAnswers(['en'], Seats::of(1), PlacePreference::online(), ['srd-5.2']), Location::online())];
        yield 'apply()' => [static fn (Site $site): mixed => $site->apply('C-1', 'R-1')];
    }

    public function testAnApplicationTakenBackLosesItsMessageWhetherItWaitedOrWasAccepted(): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $site->campaign('C-1');
            $site->oneShot('T-1');
            $pending = $site->apply('C-1', 'R-1');
            $accepted = $site->apply('T-1', 'R-2');

            self::assertSame(ResponseStatus::Withdrawn, $site->lookingForGroup->withdraw($pending)->status);
            self::assertNull($site->message('R-1'));
            self::assertSame(['R-2'], $site->recordedApplicationsOf('pl'));

            $site->lookingForGroup->withdraw($accepted);

            self::assertNull($site->message('R-2'));
            self::assertSame([], $site->ledger->writtenBy(MemberId::of('pl'), RecordKind::Application, 10));
            self::assertInstanceOf(IntroductionEnded::class, array_last($site->members->events));
        }
    }

    public function testAPostForgottenIsFoundByNoSearchUntilItIsEdited(): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $site->campaign('C-1');
            $site->campaign('C-2');
            $site->apply('C-1', 'R-1');
            $site->apply('C-2', 'R-2');
            $site->lookingForGroup->forget(ListingId::of('C-1'));

            self::assertNull($site->details->get(ListingId::of('C-1')));
            self::assertNull($site->message('R-1'));
            self::assertSame('I played twice.', $site->message('R-2'));
            self::assertSame(['C-2'], array_keys($site->records->postsOf(MemberId::of('gm'))));

            $site->lookingForGroup->edit(ListingId::of('C-1'), Title::of('Back'), new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(3)), Location::online());

            self::assertSame(['C-1', 'C-2'], array_keys($site->records->postsOf(MemberId::of('gm'))));
            self::assertNull($site->lookingForGroup->applicationMessage(ResponseId::of('R-1')));
        }
    }

    /**
     * @param Closure(): mixed $write
     */
    private function failure(Closure $write): Throwable
    {
        try {
            $write();
        } catch (Throwable $throwable) {
            return $throwable;
        }

        self::fail('The write went through.');
    }
}
