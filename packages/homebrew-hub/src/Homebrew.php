<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use DateTimeImmutable;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;

/**
 * A homebrew shared on the hub: house rules an author publishes for any table to adopt, in numbered releases, with the
 * title, summary and tags it is listed under, the credit of what it remixes, the members who endorse it, whether its
 * author retired it, and the version the store keeps it at.
 */
final readonly class Homebrew
{
    /** The most characters of the identifier of a homebrew. */
    public const int MAX_ID = 48;

    /** The most releases of a homebrew. */
    public const int MAX_RELEASES = 50;

    /** The most homebrews a remix credits, the original first. */
    public const int MAX_LINEAGE = 10;

    /** The most members who endorse a homebrew. */
    public const int MAX_ENDORSEMENTS = 10_000;

    public string $title;

    public ?string $summary;

    /** @var list<string> sorted */
    public array $tags;

    /** @var non-empty-list<Release> numbered from 1, oldest first */
    public array $releases;

    /** @var list<Origin> the original first, the homebrew remixed last */
    public array $lineage;

    /** @var list<string> sorted */
    public array $endorsers;

    /**
     * @param string             $id        the identifier of the homebrew, 48 characters at most
     * @param string             $author    the identifier of its author, who alone publishes and retires it
     * @param list<Release>      $releases  numbered from 1, oldest first
     * @param list<string>       $tags      identifiers the hub lists the homebrew under, each once
     * @param list<Origin>       $lineage   what the homebrew remixes, the original first
     * @param list<string>       $endorsers the identifiers of the members who endorse it, each once, never its author
     * @param ?DateTimeImmutable $retiredAt when its author retired it, null while it is listed
     * @param int                $version   the version the store keeps it at, 0 when never kept
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $id,
        public string $author,
        string $title,
        array $releases,
        ?string $summary = null,
        array $tags = [],
        array $lineage = [],
        array $endorsers = [],
        public ?DateTimeImmutable $retiredAt = null,
        public int $version = 0,
    ) {
        Identifier::check($id, 'a homebrew', self::MAX_ID);
        Identifier::check($author, 'an author');
        [$this->title, $this->summary, $this->tags] = Draft::listing($title, $summary, $tags);

        if ([] === $releases) {
            throw InvalidHomebrew::because(\sprintf('A homebrew has 1 to %d releases.', self::MAX_RELEASES));
        }

        foreach ($releases as $position => $release) {
            if ($release->number() !== $position + 1) {
                throw InvalidHomebrew::because('The releases of a homebrew are numbered from 1, oldest first.');
            }
        }

        if (\count($lineage) > self::MAX_LINEAGE) {
            throw InvalidHomebrew::because(\sprintf('A homebrew credits %d homebrews at most.', self::MAX_LINEAGE));
        }

        if (\count($endorsers) > self::MAX_ENDORSEMENTS) {
            throw InvalidHomebrew::because(\sprintf('A homebrew is endorsed by %d members at most.', self::MAX_ENDORSEMENTS));
        }

        foreach ($endorsers as $endorser) {
            Identifier::check($endorser, 'a member');
        }

        $sorted = array_unique($endorsers);
        if (\count($sorted) !== \count($endorsers) || \in_array($author, $sorted, true)) {
            throw InvalidHomebrew::because('A member endorses a homebrew once, and its author never does.');
        }

        sort($sorted, \SORT_STRING);

        if ($version < 0) {
            throw InvalidHomebrew::because('The version of a homebrew is 0 or more.');
        }

        $this->releases = $releases;
        $this->lineage = $lineage;
        $this->endorsers = $sorted;
    }

    public function latest(): Release
    {
        return $this->releases[\count($this->releases) - 1];
    }

    /**
     * The release of the number, or null when the homebrew has none.
     */
    public function release(int $number): ?Release
    {
        return $this->releases[$number - 1] ?? null;
    }

    /**
     * The homebrew this one remixes, or null when it is an original.
     */
    public function source(): ?Origin
    {
        return [] === $this->lineage ? null : $this->lineage[\count($this->lineage) - 1];
    }

    public function isRetired(): bool
    {
        return $this->retiredAt instanceof DateTimeImmutable;
    }

    public function endorsements(): int
    {
        return \count($this->endorsers);
    }

    public function isEndorsedBy(string $member): bool
    {
        return \in_array($member, $this->endorsers, true);
    }

    /**
     * The homebrew with a release more, listed under the title, summary and tags of the draft.
     *
     * @throws InvalidHomebrew when the homebrew has the most releases
     */
    public function withRelease(Release $release, Draft $draft): self
    {
        return new self($this->id, $this->author, $draft->title, [...$this->releases, $release], $draft->summary, $draft->tags, $this->lineage, $this->endorsers, $this->retiredAt, $this->version);
    }

    /**
     * The homebrew endorsed by the member, or not, as asked.
     *
     * @throws InvalidHomebrew when the member is not an identifier, is the author, or the homebrew has the most endorsements
     */
    public function withEndorsement(string $member, bool $endorsed): self
    {
        $endorsers = [];
        foreach ($this->endorsers as $other) {
            if ($other !== $member) {
                $endorsers[] = $other;
            }
        }

        if ($endorsed) {
            $endorsers[] = $member;
        }

        return new self($this->id, $this->author, $this->title, $this->releases, $this->summary, $this->tags, $this->lineage, $endorsers, $this->retiredAt, $this->version);
    }

    public function retired(DateTimeImmutable $at): self
    {
        return new self($this->id, $this->author, $this->title, $this->releases, $this->summary, $this->tags, $this->lineage, $this->endorsers, $at, $this->version);
    }

    /**
     * The homebrew at another version; for stores.
     *
     * @throws InvalidHomebrew when the version is negative
     */
    public function withVersion(int $version): self
    {
        return new self($this->id, $this->author, $this->title, $this->releases, $this->summary, $this->tags, $this->lineage, $this->endorsers, $this->retiredAt, $version);
    }
}
