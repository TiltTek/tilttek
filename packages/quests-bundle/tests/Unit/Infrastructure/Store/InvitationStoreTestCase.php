<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Gathering\Answer;
use Tilttek\Quests\Gathering\Invitation;
use Tilttek\Quests\Store\InvitationStore;

/**
 * The contract every invitation store passes: extend it with the store to test.
 */
abstract class InvitationStoreTestCase extends TestCase
{
    abstract protected function store(): InvitationStore;

    public function testAnInvitationIsKeptPerQuestAndMember(): void
    {
        $store = $this->store();
        $leader = new Invitation('raid', self::ref('team:red'), self::ref('member:2'), self::at('2026-11-01 10:00'), true, Answer::Accepted, self::at('2026-11-01 10:00'));
        $invitee = new Invitation('raid', self::ref('team:red'), self::ref('member:1'), self::at('2026-11-01 10:00'));
        $other = new Invitation('siege', self::ref('team:blue'), self::ref('member:2'), self::at('2026-11-01 09:00'));

        self::assertNull($store->find('raid', self::ref('member:1')));
        $store->save($leader);
        $store->save($invitee);
        $store->save($other);
        self::assertEquals($invitee, $store->find('raid', self::ref('member:1')));

        $declined = $invitee->answer(Answer::Declined, self::at('2026-11-02 10:00'));
        $store->save($declined);
        self::assertEquals($declined, $store->find('raid', self::ref('member:1')));
        self::assertEquals([$declined, $leader], $store->ofTeam('raid', self::ref('team:red')));
        self::assertSame([], $store->ofTeam('raid', self::ref('team:blue')));
        self::assertSame([], $store->ofTeam('siege', self::ref('team:red')));
        self::assertEquals([$leader, $other], $store->ofMember(self::ref('member:2')));
        self::assertNull($store->find('siege', self::ref('member:1')));
    }

    public function testAMemberIsErased(): void
    {
        $store = $this->store();
        $store->save(new Invitation('raid', self::ref('team:red'), self::ref('member:1'), self::at('2026-11-01 10:00')));
        $store->save(new Invitation('siege', self::ref('team:red'), self::ref('member:1'), self::at('2026-11-01 10:00')));
        $store->save(new Invitation('raid', self::ref('team:red'), self::ref('member:2'), self::at('2026-11-01 10:00')));

        self::assertSame(2, $store->eraseMember(self::ref('member:1')));
        self::assertSame([], $store->ofMember(self::ref('member:1')));
        self::assertCount(1, $store->ofTeam('raid', self::ref('team:red')));
    }

    protected static function ref(string $reference): ResourceReference
    {
        return ResourceReference::fromString($reference);
    }

    protected static function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
