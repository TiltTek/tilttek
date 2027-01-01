<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Exception\InvalidBadge;

/**
 * A request or a nomination for a badge, waiting for a person to approve or refuse it: the candidate, the nominator
 * when a peer proposes them, the text that supports it and, for a request, the reference of a file the application
 * keeps — a photo of the painted figure, of the costume. Once decided, it names the reviewer, the moment and their
 * answer, which a refusal always gives. It is immutable: a decision returns a new claim.
 */
final readonly class Claim
{
    public const int MAX_TEXT_LENGTH = 2000;

    public function __construct(
        public string $id,
        public ClaimKind $kind,
        public string $badge,
        public ResourceReference $candidate,
        public string $text,
        public DateTimeImmutable $submittedAt,
        public ?ResourceReference $nominator = null,
        public ?string $evidence = null,
        public ClaimStatus $status = ClaimStatus::Pending,
        public ?ResourceReference $reviewer = null,
        public ?DateTimeImmutable $decidedAt = null,
        public ?string $answer = null,
    ) {
        if (1 !== preg_match('/^[a-z0-9_-]{1,64}$/D', $id)) {
            throw InvalidBadge::because(\sprintf('"%s" is not a claim id: 1 to 64 lower-case letters, digits, "_" or "-".', $id));
        }

        if ('' === trim($text) || mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            throw InvalidBadge::because(\sprintf('The text of a claim is 1 to %d characters.', self::MAX_TEXT_LENGTH));
        }

        if ((ClaimKind::Nomination === $kind) !== $nominator instanceof ResourceReference) {
            throw InvalidBadge::because('A nomination names its nominator, and a request none.');
        }

        if (null !== $evidence && ('' === $evidence || \strlen($evidence) > 255 || ClaimKind::Nomination === $kind)) {
            throw InvalidBadge::because('The evidence of a request is a reference of 1 to 255 bytes; a nomination has none.');
        }

        $decided = $reviewer instanceof ResourceReference && $decidedAt instanceof DateTimeImmutable;
        $undecided = !$reviewer instanceof ResourceReference && !$decidedAt instanceof DateTimeImmutable && null === $answer;

        if (ClaimStatus::Pending === $status ? !$undecided : !$decided) {
            throw InvalidBadge::because('A pending claim has no decision, and a decided one names its reviewer and moment.');
        }

        if (ClaimStatus::Refused === $status && (null === $answer || '' === trim($answer) || mb_strlen($answer) > self::MAX_TEXT_LENGTH)) {
            throw InvalidBadge::because(\sprintf('A refusal says why, in 1 to %d characters.', self::MAX_TEXT_LENGTH));
        }
    }

    public function approve(ResourceReference $reviewer, DateTimeImmutable $at, ?string $answer = null): self
    {
        return $this->decide(ClaimStatus::Approved, $reviewer, $at, $answer);
    }

    public function refuse(ResourceReference $reviewer, DateTimeImmutable $at, string $answer): self
    {
        return $this->decide(ClaimStatus::Refused, $reviewer, $at, $answer);
    }

    public function isPending(): bool
    {
        return ClaimStatus::Pending === $this->status;
    }

    /**
     * The same claim once its reviewer is erased: the decision stays, without their name.
     */
    public function withReviewerErased(): self
    {
        return $this->isPending() ? $this : new self($this->id, $this->kind, $this->badge, $this->candidate, $this->text, $this->submittedAt, $this->nominator, $this->evidence, $this->status, Erasure::erasedMember(), $this->decidedAt, $this->answer);
    }

    private function decide(ClaimStatus $status, ResourceReference $reviewer, DateTimeImmutable $at, ?string $answer): self
    {
        if (!$this->isPending()) {
            throw InvalidBadge::because(\sprintf('The claim "%s" is already %s.', $this->id, $this->status->value));
        }

        return new self($this->id, $this->kind, $this->badge, $this->candidate, $this->text, $this->submittedAt, $this->nominator, $this->evidence, $status, $reviewer, $at, $answer);
    }
}
