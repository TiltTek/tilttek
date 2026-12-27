<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Completion;
use Tilttek\Quests\Contribution;
use Tilttek\Quests\Duel\Duel;
use Tilttek\Quests\Duel\DuelStatus;
use Tilttek\Quests\Enrolment;
use Tilttek\Quests\Gathering\Invitation;
use Tilttek\Quests\QuestReader;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCatalog;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalContributionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalDuelStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalEnrolmentStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalInvitationStore;
use Tilttek\QuestsBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testAQuestIsRemovedByItsVeryCode(): void
    {
        $catalog = new DbalCatalog($this->connection, new QuestReader());
        $catalog->save('walk', ['steps' => [['verbs' => ['walk.done']]]]);
        $catalog->remove('walk ');

        self::assertTrue($catalog->has('walk'));
        $catalog->remove('walk');
        self::assertFalse($catalog->has('walk'));
    }

    public function testTheCompletionsOfASubjectAreNeverThoseOfAnother(): void
    {
        $store = new DbalCompletionStore($this->connection);
        $completion = new Completion('walk', '2026-11-12', self::member('ann'), self::at(), 'a1');
        self::assertTrue($store->add($completion));
        self::assertFalse($store->add($completion));

        $this->assertRefused(static fn (): bool => $store->add(new Completion('walk', '2026-11-12', self::member('ann '), self::at(), 'a2')));
        self::assertNull($store->find('walk', '2026-11-12', self::member('ann ')));
        self::assertNull($store->latest('walk', self::member('ann ')));
        self::assertSame([], $store->ofSubject(self::member('ann ')));
        self::assertSame(0, $store->eraseSubject(self::member('ann ')));

        self::assertEquals($completion, $store->find('walk', '2026-11-12', self::member('ann')));
        self::assertEquals($completion, $store->latest('walk', self::member('ann')));
        self::assertEquals([$completion], $store->ofSubject(self::member('ann')));
        self::assertSame(1, $store->eraseSubject(self::member('ann')));
    }

    public function testTheContributionsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalContributionStore($this->connection);
        $contribution = new Contribution('walk', 'one', self::member('ann'), 'a1', 1, self::at());
        $later = new Contribution('walk', 'one', self::member('bo'), 'a2', 1, self::at('2026-11-12 21:00'));
        $store->add(new Contribution('walk', 'one', self::member('bo '), 'a0', 1, self::at()));
        $store->add($contribution);
        $store->add($later);

        self::assertSame([], $store->of('walk', [self::member('ann ')]));
        self::assertEquals([$later], $store->of('walk', [self::member('ann '), self::member('bo')]));
        self::assertEquals([$contribution], $store->of('walk', [self::member('ann')]));
        self::assertCount(3, $store->of('walk'));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals([$contribution], $store->ofMember(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheDuelsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalDuelStore($this->connection);
        $offered = new Duel('d1', 'walk', self::member('ann'), self::member('bo'), self::at(), DuelStatus::Accepted, self::at(), self::at('2026-11-13'));
        $received = new Duel('d2', 'walk', self::member('bo'), self::member('ann'), self::at(), DuelStatus::Accepted, self::at(), self::at('2026-11-13'));
        $store->save($offered);
        $store->save($received);

        self::assertNull($store->find('d1 '));
        self::assertEquals($offered, $store->find('d1'));
        self::assertSame([], $store->accepted('walk', self::member('ann ')));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals([$offered, $received], $store->accepted('walk', self::member('ann')));
        self::assertSame([], $store->accepted('run', self::member('ann')));
        self::assertEquals([$offered, $received], $store->ofMember(self::member('ann')));
        self::assertSame(2, $store->eraseMember(self::member('ann')));
    }

    public function testTheEnrolmentOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalEnrolmentStore($this->connection);
        $enrolment = new Enrolment('walk', self::member('ann'), self::at());
        $store->save($enrolment);
        $store->save($enrolment);

        $this->assertRefused(static fn () => $store->save(new Enrolment('walk', self::member('ann '), self::at())));
        self::assertNull($store->find('walk', self::member('ann ')));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals($enrolment, $store->find('walk', self::member('ann')));
        self::assertEquals([$enrolment], $store->ofMember(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheInvitationsOfAMemberOrOfATeamAreNeverThoseOfAnother(): void
    {
        $store = new DbalInvitationStore($this->connection);
        $team = ResourceReference::of('team', 't');
        $invitation = new Invitation('walk', $team, self::member('ann'), self::at());
        $store->save($invitation);
        $store->save($invitation);

        $this->assertRefused(static fn () => $store->save(new Invitation('walk', $team, self::member('ann '), self::at())));
        self::assertNull($store->find('walk', self::member('ann ')));
        self::assertSame([], $store->ofTeam('walk', ResourceReference::of('team', 't ')));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals($invitation, $store->find('walk', self::member('ann')));
        self::assertEquals([$invitation], $store->ofTeam('walk', $team));
        $earlier = new Invitation('run', $team, self::member('ann'), self::at());
        $store->save($earlier);
        self::assertEquals([$earlier, $invitation], $store->ofMember(self::member('ann')));
        self::assertSame(2, $store->eraseMember(self::member('ann')));
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (IdentifierTaken $identifierTaken) {
            self::assertStringContainsString('final spaces', $identifierTaken->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
