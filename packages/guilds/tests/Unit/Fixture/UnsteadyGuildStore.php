<?php

declare(strict_types=1);

namespace Tilttek\Guilds\Tests\Unit\Fixture;

use Closure;
use Override;
use RuntimeException;
use Tilttek\Guilds\Contract\GuildStore;
use Tilttek\Guilds\Guild;
use Tilttek\Guilds\JoinRequest;
use Tilttek\Guilds\Membership;

/**
 * A store another request writes to between a read and the write that follows it, or whose connection drops between two
 * writes.
 */
final class UnsteadyGuildStore implements GuildStore
{
    private ?string $watched = null;

    /**
     * @var (Closure(): void)|null
     */
    private ?Closure $rival = null;

    private ?int $writesLeft = null;

    public function __construct(
        private readonly GuildStore $store,
    ) {
    }

    /**
     * Runs the rival once, right after the membership of this member is read.
     *
     * @param Closure(): void $rival
     */
    public function racing(string $member, Closure $rival): void
    {
        $this->watched = $member;
        $this->rival = $rival;
    }

    /**
     * Fails every write of a membership after this many.
     */
    public function dropAfter(int $writes): void
    {
        $this->writesLeft = $writes;
    }

    #[Override]
    public function guild(string $guild): ?Guild
    {
        return $this->store->guild($guild);
    }

    #[Override]
    public function saveGuild(Guild $guild): void
    {
        $this->store->saveGuild($guild);
    }

    #[Override]
    public function removeGuild(string $guild): void
    {
        $this->store->removeGuild($guild);
    }

    #[Override]
    public function membership(string $guild, string $member): ?Membership
    {
        $membership = $this->store->membership($guild, $member);
        $rival = $this->rival;

        if ($member === $this->watched && $rival instanceof Closure) {
            $this->rival = null;
            $rival();
        }

        return $membership;
    }

    #[Override]
    public function memberships(string $guild): array
    {
        return $this->store->memberships($guild);
    }

    #[Override]
    public function countMembers(string $guild): int
    {
        return $this->store->countMembers($guild);
    }

    #[Override]
    public function saveMembership(Membership $membership): void
    {
        if (null !== $this->writesLeft && 0 > --$this->writesLeft) {
            throw new RuntimeException('The connection dropped.');
        }

        $this->store->saveMembership($membership);
    }

    #[Override]
    public function handOver(string $guild, string $from, string $to): bool
    {
        return $this->store->handOver($guild, $from, $to);
    }

    #[Override]
    public function removeMembership(string $guild, string $member): void
    {
        $this->store->removeMembership($guild, $member);
    }

    #[Override]
    public function membershipsOf(string $member): array
    {
        return $this->store->membershipsOf($member);
    }

    #[Override]
    public function request(string $guild, string $member): ?JoinRequest
    {
        return $this->store->request($guild, $member);
    }

    #[Override]
    public function requests(string $guild): array
    {
        return $this->store->requests($guild);
    }

    #[Override]
    public function countRequests(string $guild): int
    {
        return $this->store->countRequests($guild);
    }

    #[Override]
    public function saveRequest(JoinRequest $request): void
    {
        $this->store->saveRequest($request);
    }

    #[Override]
    public function removeRequest(string $guild, string $member): void
    {
        $this->store->removeRequest($guild, $member);
    }

    #[Override]
    public function requestsOf(string $member): array
    {
        return $this->store->requestsOf($member);
    }
}
