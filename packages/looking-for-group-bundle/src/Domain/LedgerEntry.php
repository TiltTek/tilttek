<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

use DateTimeImmutable;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;

/**
 * One record of a member: the listing's identifier for a post, the response's for an application.
 */
final readonly class LedgerEntry
{
    public function __construct(
        public RecordKind $kind,
        public string $id,
        public ListingId $listing,
        public MemberId $author,
        public DateTimeImmutable $writtenAt,
    ) {
    }

    public static function post(ListingId $listing, MemberId $author, DateTimeImmutable $writtenAt): self
    {
        return new self(RecordKind::Post, $listing->value, $listing, $author, $writtenAt);
    }

    public static function application(ResponseId $response, ListingId $listing, MemberId $applicant, DateTimeImmutable $writtenAt): self
    {
        return new self(RecordKind::Application, $response->value, $listing, $applicant, $writtenAt);
    }
}
