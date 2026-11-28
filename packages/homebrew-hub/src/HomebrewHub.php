<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use Psr\Clock\ClockInterface;
use Tilttek\HomebrewHub\Contract\HomebrewObserver;
use Tilttek\HomebrewHub\Contract\HomebrewStore;
use Tilttek\HomebrewHub\Event\EndorsementWithdrawn;
use Tilttek\HomebrewHub\Event\HomebrewEndorsed;
use Tilttek\HomebrewHub\Event\HomebrewEvent;
use Tilttek\HomebrewHub\Event\HomebrewRemixed;
use Tilttek\HomebrewHub\Event\HomebrewRetired;
use Tilttek\HomebrewHub\Event\ReleasePublished;
use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Exception\HomebrewNotFound;
use Tilttek\HomebrewHub\Exception\HomebrewRefused;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;
use Tilttek\HomebrewHub\View\HomebrewCard;
use Tilttek\TableRules\Diff\RulebookDiff;
use Tilttek\TableRules\Diff\RulebookDiffer;

/**
 * The service of the hub: an author publishes a homebrew and its next releases, remixes the release of another under a
 * licence that allows it, retires it; a member endorses it or withdraws the endorsement; anyone finds homebrews, reads
 * their releases and what changed between two. It reads from the store, changes, keeps, then tells the observer what
 * happened, each fact once. It keeps no state between calls: everything is in the store, and the time comes from the
 * PSR-20 clock.
 *
 * The service trusts its caller to say who is calling: the author for themselves, a member for themselves.
 */
final readonly class HomebrewHub
{
    private RulebookDiffer $differ;

    public function __construct(
        private HomebrewStore $store,
        private ClockInterface $clock,
        private ?HomebrewObserver $observer = null,
    ) {
        $this->differ = new RulebookDiffer();
    }

    /**
     * @throws InvalidHomebrew  when the identifier is not one
     * @throws HomebrewNotFound when no homebrew has it
     */
    public function homebrew(string $id): Homebrew
    {
        return $this->store->homebrew(Identifier::check($id, 'a homebrew', Homebrew::MAX_ID)) ?? throw HomebrewNotFound::homebrew($id);
    }

    /**
     * @throws InvalidHomebrew  when the identifier is not one
     * @throws HomebrewNotFound when no homebrew has it, or it has no release of the number
     */
    public function release(string $id, int $number): Release
    {
        return $this->homebrew($id)->release($number) ?? throw HomebrewNotFound::release($id, $number);
    }

    /**
     * Publishes a homebrew: release 1 when no homebrew has the identifier, else the next release, which its author
     * alone publishes. A release of a remix keeps to the licence of the homebrew it remixes, unless its author is the
     * same.
     *
     * @throws InvalidHomebrew  when an identifier is not one
     * @throws HomebrewRefused  when someone other than the author publishes, the homebrew is retired or has the most
     *                          releases, the draft is the latest release again, or the licence of the source forbids it
     * @throws HomebrewConflict when the homebrew changed since it was read
     */
    public function publish(string $id, string $author, Draft $draft): Homebrew
    {
        Identifier::check($id, 'a homebrew', Homebrew::MAX_ID);
        Identifier::check($author, 'an author');
        $homebrew = $this->store->homebrew($id);
        if (!$homebrew instanceof Homebrew) {
            $release = new Release($draft->toVersion(1, $this->clock->now(), $author), $draft->licence);

            return $this->keep(new Homebrew($id, $author, $draft->title, [$release], $draft->summary, $draft->tags), [new ReleasePublished($id, 1)]);
        }

        if ($homebrew->author !== $author) {
            throw HomebrewRefused::because(\sprintf('Only the author of the homebrew %s publishes it.', $id));
        }

        $this->refuseRetired($homebrew);
        $number = \count($homebrew->releases) + 1;
        if ($number > Homebrew::MAX_RELEASES) {
            throw HomebrewRefused::because(\sprintf('The homebrew %s has the most releases.', $id));
        }

        $source = $homebrew->source();
        if ($source instanceof Origin) {
            $this->refuseLicence($source, $author, $draft->licence);
        }

        $release = new Release($draft->toVersion($number, $this->clock->now(), $author), $draft->licence);
        if ($release->sameAs($homebrew->latest())) {
            throw HomebrewRefused::because(\sprintf('The latest release of the homebrew %s is already that.', $id));
        }

        return $this->keep($homebrew->withRelease($release, $draft), [new ReleasePublished($id, $number)]);
    }

    /**
     * Makes a new homebrew from a release of another one, crediting it and every homebrew it remixes. Someone other
     * than the author of the source remixes it under a licence the source allows.
     *
     * @param string $id            the identifier of the new homebrew
     * @param string $source        the identifier of the homebrew remixed
     * @param int    $sourceRelease the number of the release remixed
     *
     * @throws InvalidHomebrew  when an identifier is not one
     * @throws HomebrewNotFound when the source or its release is not found
     * @throws HomebrewRefused  when a homebrew has the identifier, the source is retired, its licence forbids the remix
     *                          or the licence of the draft, or the source credits the most homebrews already
     * @throws HomebrewConflict when a homebrew of the identifier was kept meanwhile
     */
    public function remix(string $id, string $author, string $source, int $sourceRelease, Draft $draft): Homebrew
    {
        Identifier::check($id, 'a homebrew', Homebrew::MAX_ID);
        Identifier::check($author, 'an author');
        $original = $this->homebrew($source);
        $remixed = $original->release($sourceRelease) ?? throw HomebrewNotFound::release($source, $sourceRelease);
        if ($this->store->homebrew($id) instanceof Homebrew) {
            throw HomebrewRefused::because(\sprintf('A homebrew has the identifier %s.', $id));
        }

        $this->refuseRetired($original);
        $origin = new Origin($original->id, $sourceRelease, $original->author, $original->title, $remixed->licence);
        $this->refuseLicence($origin, $author, $draft->licence);
        if (\count($original->lineage) >= Homebrew::MAX_LINEAGE) {
            throw HomebrewRefused::because(\sprintf('The homebrew %s credits the most homebrews already.', $source));
        }

        $release = new Release($draft->toVersion(1, $this->clock->now(), $author), $draft->licence);
        $homebrew = new Homebrew($id, $author, $draft->title, [$release], $draft->summary, $draft->tags, [...$original->lineage, $origin]);

        return $this->keep($homebrew, [new HomebrewRemixed($id, $source, $sourceRelease), new ReleasePublished($id, 1)]);
    }

    /**
     * Records that the member endorses the homebrew. Endorsing again changes nothing.
     *
     * @throws InvalidHomebrew  when an identifier is not one
     * @throws HomebrewNotFound when no homebrew has the identifier
     * @throws HomebrewRefused  when the member is its author, it is retired, or it has the most endorsements
     * @throws HomebrewConflict when the homebrew changed since it was read
     */
    public function endorse(string $id, string $member): Homebrew
    {
        Identifier::check($member, 'a member');
        $homebrew = $this->homebrew($id);
        if ($homebrew->author === $member) {
            throw HomebrewRefused::because('The author of a homebrew does not endorse it.');
        }

        if ($homebrew->isEndorsedBy($member)) {
            return $homebrew;
        }

        $this->refuseRetired($homebrew);
        if ($homebrew->endorsements() >= Homebrew::MAX_ENDORSEMENTS) {
            throw HomebrewRefused::because(\sprintf('The homebrew %s has the most endorsements.', $id));
        }

        return $this->keep($homebrew->withEndorsement($member, true), [new HomebrewEndorsed($id, $member)]);
    }

    /**
     * Withdraws the member's endorsement of the homebrew, retired or not. Withdrawing what is not given changes nothing.
     *
     * @throws InvalidHomebrew  when an identifier is not one
     * @throws HomebrewNotFound when no homebrew has the identifier
     * @throws HomebrewConflict when the homebrew changed since it was read
     */
    public function withdrawEndorsement(string $id, string $member): Homebrew
    {
        Identifier::check($member, 'a member');
        $homebrew = $this->homebrew($id);
        if (!$homebrew->isEndorsedBy($member)) {
            return $homebrew;
        }

        return $this->keep($homebrew->withEndorsement($member, false), [new EndorsementWithdrawn($id, $member)]);
    }

    /**
     * Retires the homebrew, for good: it is no longer found unless a search asks for the retired ones, no table adopts
     * it and no one remixes it; the tables that follow it keep the release they adopted. Retiring it again changes
     * nothing.
     *
     * @throws InvalidHomebrew  when an identifier is not one
     * @throws HomebrewNotFound when no homebrew has the identifier
     * @throws HomebrewRefused  when someone other than the author retires it
     * @throws HomebrewConflict when the homebrew changed since it was read
     */
    public function retire(string $id, string $author): Homebrew
    {
        Identifier::check($author, 'an author');
        $homebrew = $this->homebrew($id);
        if ($homebrew->author !== $author) {
            throw HomebrewRefused::because(\sprintf('Only the author of the homebrew %s retires it.', $id));
        }

        if ($homebrew->isRetired()) {
            return $homebrew;
        }

        return $this->keep($homebrew->retired($this->clock->now()), [new HomebrewRetired($id)]);
    }

    /**
     * The homebrews that answer the search, as cards for a list.
     *
     * @return list<HomebrewCard>
     */
    public function search(HomebrewSearch $search): array
    {
        return array_map(HomebrewCard::of(...), $this->store->search($search));
    }

    /**
     * What changed from one release of the homebrew to another, rule by rule and line by line. The releases may be
     * compared in either order.
     *
     * @throws InvalidHomebrew  when the identifier is not one
     * @throws HomebrewNotFound when no homebrew has it, or it has no release of one of the numbers
     */
    public function diff(string $id, int $from, int $to): RulebookDiff
    {
        $homebrew = $this->homebrew($id);
        $before = $homebrew->release($from) ?? throw HomebrewNotFound::release($id, $from);
        $after = $homebrew->release($to) ?? throw HomebrewNotFound::release($id, $to);

        return $this->differ->diff($before->version, $after->version);
    }

    /**
     * @throws HomebrewRefused when the homebrew is retired
     */
    private function refuseRetired(Homebrew $homebrew): void
    {
        if ($homebrew->isRetired()) {
            throw HomebrewRefused::because(\sprintf('The homebrew %s is retired.', $homebrew->id));
        }
    }

    /**
     * @throws HomebrewRefused when someone other than the author of the source publishes under a licence it forbids
     */
    private function refuseLicence(Origin $source, string $author, Licence $licence): void
    {
        if ($source->author !== $author && !$source->licence->permitsRemixUnder($licence)) {
            throw HomebrewRefused::because(\sprintf('The licence of the homebrew %s does not allow a remix under %s.', $source->homebrew, $licence->value));
        }
    }

    /**
     * @param list<HomebrewEvent> $events
     *
     * @throws HomebrewConflict when the homebrew changed since it was read
     */
    private function keep(Homebrew $homebrew, array $events): Homebrew
    {
        $kept = $this->store->save($homebrew);
        foreach ($events as $event) {
            $this->observer?->notify($event);
        }

        return $kept;
    }
}
