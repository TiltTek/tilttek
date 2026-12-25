<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Application;

use Closure;
use DateInterval;
use Generator;
use InvalidArgumentException;
use Phil\Listings\Listing;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;
use Phil\MatchmakingBundle\Domain\Contract\PartnerListings;
use Phil\MatchmakingBundle\Domain\MatchmakingTerms;
use Psr\Clock\ClockInterface;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\PurgeResult;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;

/**
 * The life of what members wrote here, the details of their posts and the messages of their applications: whose they
 * are, and when they go.
 *
 * Forgetting removes the ledger's entry last, so that one interrupted halfway is found again by the next. Every
 * step may run twice.
 */
final readonly class PostRecords
{
    public const int DEFAULT_RETENTION_DAYS = 180;

    /** An application waits for its author at most this long: its message never goes before the answer. */
    public const int MIN_RETENTION_DAYS = MatchmakingTerms::MAX_ANSWER_DAYS;

    public const int MAX_RETENTION_DAYS = 3_650;

    private const int PAGE = 100;

    public function __construct(
        private TableDetailsStore $details,
        private ApplicationMessages $messages,
        private RecordLedger $ledger,
        private PartnerListings $listings,
        private ClockInterface $clock,
        private int $messageRetentionDays = self::DEFAULT_RETENTION_DAYS,
    ) {
        if ($messageRetentionDays < self::MIN_RETENTION_DAYS || $messageRetentionDays > self::MAX_RETENTION_DAYS) {
            throw new InvalidArgumentException(\sprintf('Messages are kept %d to %d days; %d is out of bounds.', self::MIN_RETENTION_DAYS, self::MAX_RETENTION_DAYS, $messageRetentionDays));
        }
    }

    public function posted(ListingId $listing, MemberId $author): void
    {
        $this->ledger->record(LedgerEntry::post($listing, $author, $this->clock->now()));
    }

    /**
     * Reserves the identifier for this application, and answers false when another has it.
     */
    public function applied(ResponseId $response, ListingId $listing, MemberId $applicant): bool
    {
        return $this->ledger->add(LedgerEntry::application($response, $listing, $applicant, $this->clock->now()));
    }

    /**
     * Deletes the details of a post and the messages of its applications.
     */
    public function forgetPost(ListingId $listing): void
    {
        $this->details->delete($listing);

        foreach ($this->entries(fn (string $after): array => $this->ledger->applicationsTo($listing, self::PAGE, $after)) as $application) {
            $this->forget($application);
        }

        $this->ledger->remove(RecordKind::Post, $listing->value);
    }

    public function forgetApplication(ResponseId $response): void
    {
        $this->messages->delete($response);
        $this->ledger->remove(RecordKind::Application, $response->value);
    }

    /**
     * Deletes everything the member wrote here, and with each post the messages of its applications.
     */
    public function forgetMember(MemberId $member): void
    {
        foreach (RecordKind::cases() as $kind) {
            foreach ($this->writtenBy($member, $kind) as $entry) {
                $this->forget($entry);
            }
        }
    }

    /**
     * The details of the member's posts, by listing.
     *
     * @return array<array-key, TableDetails>
     */
    public function postsOf(MemberId $member): array
    {
        $posts = [];

        foreach ($this->writtenBy($member, RecordKind::Post) as $entry) {
            $details = $this->details->get($entry->listing);

            if ($details instanceof TableDetails) {
                $posts[$entry->id] = $details;
            }
        }

        return $posts;
    }

    /**
     * The messages the member wrote, by response, each with its ledger entry.
     *
     * @return array<array-key, array{LedgerEntry, ApplicationMessage}>
     */
    public function applicationsOf(MemberId $member): array
    {
        $applications = [];

        foreach ($this->writtenBy($member, RecordKind::Application) as $entry) {
            $message = $this->messages->get(ResponseId::of($entry->id));

            if ($message instanceof ApplicationMessage) {
                $applications[$entry->id] = [$entry, $message];
            }
        }

        return $applications;
    }

    /**
     * Forgets the messages older than their retention, then the posts whose listing the application deleted. The messages
     * go first: a listing the store cannot read never keeps them past their term.
     */
    public function purge(): PurgeResult
    {
        $posts = 0;
        $messages = 0;

        $before = $this->clock->now()->sub(new DateInterval(\sprintf('P%dD', $this->messageRetentionDays)));

        foreach ($this->entries(fn (string $after): array => $this->ledger->applicationsBefore($before, self::PAGE, $after)) as $application) {
            $this->forget($application);
            ++$messages;
        }

        foreach ($this->entries(fn (string $after): array => $this->ledger->posts(self::PAGE, $after)) as $post) {
            if (!$this->listings->get($post->listing) instanceof Listing) {
                $this->forget($post);
                ++$posts;
            }
        }

        return new PurgeResult($posts, $messages);
    }

    private function forget(LedgerEntry $entry): void
    {
        match ($entry->kind) {
            RecordKind::Post => $this->forgetPost($entry->listing),
            RecordKind::Application => $this->forgetApplication(ResponseId::of($entry->id)),
        };
    }

    /**
     * @return Generator<int, LedgerEntry>
     */
    private function writtenBy(MemberId $member, RecordKind $kind): Generator
    {
        return $this->entries(fn (string $after): array => $this->ledger->writtenBy($member, $kind, self::PAGE, $after));
    }

    /**
     * Every entry, page by page; the ones already given may be removed on the way.
     *
     * @param Closure(string): list<LedgerEntry> $read
     *
     * @return Generator<int, LedgerEntry>
     */
    private function entries(Closure $read): Generator
    {
        $after = '';

        do {
            $page = $read($after);

            foreach ($page as $entry) {
                $after = $entry->id;

                yield $entry;
            }
        } while (self::PAGE === \count($page));
    }
}
