<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Psr\Clock\ClockInterface;
use SplFileInfo;
use Throwable;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Application\Contract\MusicLibrary;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Domain\Event\EntryPromoted;
use Tilttek\CosplayContestBundle\Domain\Event\EntryRegistered;
use Tilttek\CosplayContestBundle\Domain\Event\EntryWithdrawn;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;

/**
 * The entries of the contests: registered, corrected, left by a contestant, withdrawn. It keeps the rules of the library
 * and the closing of the registrations; who may ask belongs to the pages. The events go out once the change is kept.
 */
final readonly class Registry
{
    public function __construct(
        private ShowStore $shows,
        private ClockInterface $clock,
        private Announcements $events,
        private ?MusicLibrary $music = null,
    ) {
    }

    /**
     * Registers an entry, or gives it back when the same member already registered it: a form sent twice makes one. The
     * file of its music, when there is one, is kept with it, and forgotten when the entry is refused.
     *
     * The agreement of a guardian is what the member says: the photos wait until an organiser confirms it by `correct()`.
     *
     * @throws CosplayContestExceptionInterface when the library refuses it
     * @throws ContestNotFound
     */
    public function register(string $contest, Entry $entry, string $registrant, ?SplFileInfo $music = null): Status
    {
        $isNew = true;
        $handed = null;
        $show = $this->keeping($contest, $entry, $music, function (Entry $entry) use ($contest, $registrant, &$isNew, &$handed): Show {
            $handed = $entry->music;

            return $this->shows->change($contest, function (Show $show) use ($entry, $registrant, &$isNew): Show {
                if ($show->registrations->has($entry->id) && $show->isRegistrant($entry->id, $registrant)) {
                    $isNew = false;

                    return $show;
                }

                $registrants = $show->registrants;
                $registrants[$entry->id] = $registrant;

                [$entry, $isUnconfirmed] = $this->said($entry, null);

                return $show->withRegistrations($show->registrations->register($entry, $this->clock->now()), $registrants)->withUnconfirmed($entry->id, $isUnconfirmed);
            });
        });
        $kept = $show->registrations->entry($entry->id);
        $status = $show->registrations->statusOf($entry->id);

        if ($isNew) {
            $this->events->tell(new EntryRegistered($contest, $kept, $status));
        } elseif ($handed !== $kept->music) {
            // The file came twice with the form: the entry keeps the first one.
            $this->forgetMusic($handed);
        }

        return $status;
    }

    /**
     * Replaces an entry in its division, its place and its status kept. Its music stays, as it is once every other change
     * is done, unless a file replaces it or it is asked to go: the music of `$entry` is not read.
     *
     * An entry with a minor stays one until an organiser says otherwise: its photos would be shown without the agreement of
     * the guardian. An organiser who says that the guardian agrees confirms it; from anybody else, the agreement waits to be
     * confirmed, and again when a contestant joins the entry or more people may see its photos.
     *
     * @param string|null $seen the `Fingerprint` of the entry the correction was made on; null replaces it whatever it is
     *
     * @throws ContestRefused                   when the registrations are closed or the entry stops having a minor, and no organiser asks, or when it changed meanwhile
     * @throws CosplayContestExceptionInterface when the library refuses it
     * @throws ContestNotFound
     */
    public function correct(string $contest, Entry $entry, bool $byOrganiser, ?SplFileInfo $music = null, bool $withoutMusic = false, ?string $seen = null): void
    {
        $gone = null;
        $this->keeping($contest, $entry->withMusic(null), $music, function (Entry $entry) use ($contest, $byOrganiser, $withoutMusic, $seen, &$gone): Show {
            return $this->shows->change($contest, function (Show $show) use ($entry, $byOrganiser, $withoutMusic, $seen, &$gone): Show {
                $kept = $show->registrations->entry($entry->id);

                if (!$byOrganiser && !$show->contest->isOpenAt($this->clock->now())) {
                    throw ContestRefused::closed();
                }

                if ($kept->division !== $entry->division) {
                    throw UnknownEntry::named($show->contest->id, $entry->id);
                }

                if (!$byOrganiser && $kept->minor && !$entry->minor) {
                    throw ContestRefused::minor();
                }

                if (null !== $seen && Fingerprint::entry($kept, $show->isUnconfirmed($entry->id)) !== $seen) {
                    throw ContestRefused::changed();
                }

                // The team changed something else: what the member said is still to confirm.
                [$entry, $isUnconfirmed] = $byOrganiser ? [$entry, $entry->minor && !$entry->guardianConsent && $show->isUnconfirmed($entry->id)] : $this->said($entry, $kept);
                $show = $show->withUnconfirmed($entry->id, $isUnconfirmed);

                if (null === $entry->music && !$withoutMusic) {
                    return self::replaced($show, $entry->withMusic($kept->music));
                }

                $gone = $kept->music;

                return self::replaced($show, $entry);
            });
        });
        $this->forgetMusic($gone);
    }

    /**
     * Withdraws an entry; the first one waiting takes its place.
     *
     * @throws UnknownEntry|ContestNotFound
     */
    public function withdraw(string $contest, string $entry): void
    {
        $this->remove($contest, static fn (Show $show): Show => $show->withRegistrations($show->registrations->withdraw($entry), $show->registrants));
    }

    /**
     * Takes a contestant out of an entry, which is withdrawn when nobody is left in it.
     *
     * @throws UnknownEntry|ContestNotFound
     */
    public function leave(string $contest, string $entry, string $person): void
    {
        $this->remove($contest, static fn (Show $show): Show => self::without($show, $show->registrations->entry($entry), $person));
    }

    /**
     * Erases a person from a contest: their entries go, or go on without them, and with them their place in the jury and
     * the scores they gave.
     *
     * @throws ContestNotFound
     */
    public function forget(string $contest, string $person): void
    {
        $this->remove($contest, static function (Show $show) use ($person): Show {
            foreach ($show->registrations->all() as $entry) {
                if ($show->isOf($entry, $person)) {
                    $show = self::without($show, $entry, $person);
                }
            }

            $others = static fn (array $people): array => array_values(array_filter($people, static fn (mixed $other): bool => $other !== $person));

            return $show->withJury(
                array_map($others, $show->judges),
                array_map(static function (array $sheets) use ($person): array {
                    unset($sheets[$person]);

                    return $sheets;
                }, $show->scores),
                array_map($others, $show->recusals),
            );
        });
    }

    /**
     * Changes the rules of a contest and what surrounds them; the entries waiting take the places added.
     *
     * @param string|null $seen the `Fingerprint` of the settings the change was made on; null replaces them whatever they are
     *
     * @throws ContestRefused                   when the settings changed meanwhile
     * @throws CosplayContestExceptionInterface when an entry no longer fits the rules
     * @throws ContestNotFound
     */
    public function configure(Contest $contest, Timetable $timetable, bool $published, bool $bestInShow, ?string $seen = null): void
    {
        $this->remove($contest->id, static function (Show $show) use ($contest, $timetable, $published, $bestInShow, $seen): Show {
            if (null !== $seen && Fingerprint::settings($show) !== $seen) {
                throw ContestRefused::changed();
            }

            return $show->withSettings($show->rebuilt($contest, $show->registrations->all()), $timetable, $published, $bestInShow);
        });
    }

    /**
     * Opens a contest.
     *
     * @throws ContestRefused when its identifier is taken
     */
    public function open(Contest $contest, Timetable $timetable, bool $published, bool $bestInShow): void
    {
        $this->shows->create(new Show(Registrations::of($contest), $timetable, $published, $bestInShow));
    }

    /**
     * Deletes a contest, everything kept of it and the music handed in.
     *
     * @throws ContestNotFound
     */
    public function delete(string $contest): void
    {
        foreach ($this->shows->delete($contest)->registrations->all() as $entry) {
            $this->forgetMusic($entry->music);
        }
    }

    /**
     * Runs a change that may withdraw or promote entries, then tells which.
     *
     * @param callable(Show): Show $change
     */
    private function remove(string $contest, callable $change): void
    {
        $before = null;
        $after = $this->shows->change($contest, static function (Show $show) use ($change, &$before): Show {
            $before = $show->registrations;

            return $change($show);
        })->registrations;

        if (!$before instanceof Registrations) {
            return;
        }

        foreach ($before->all() as $entry) {
            if (!$after->has($entry->id)) {
                $this->forgetMusic($entry->music);
                $this->events->tell(new EntryWithdrawn($contest, $entry));
            } elseif (Status::Waitlisted === $before->statusOf($entry->id) && Status::Registered === $after->statusOf($entry->id)) {
                $this->events->tell(new EntryPromoted($contest, $after->entry($entry->id)));
            }
        }
    }

    /**
     * Keeps the file handed in, then runs the change with the entry that names it. The file goes when the change is not
     * kept, and only then.
     *
     * @param callable(Entry): Show $change
     */
    private function keeping(string $contest, Entry $entry, ?SplFileInfo $file, callable $change): Show
    {
        if (!$file instanceof SplFileInfo || !$this->music instanceof MusicLibrary) {
            return $change($entry);
        }

        $reference = $this->music->keep($file, $contest, $entry->id);

        try {
            return $change($entry->withMusic($reference));
        } catch (Throwable $throwable) {
            $this->music->forget($reference);

            throw $throwable;
        }
    }

    private function forgetMusic(?string $reference): void
    {
        if (null !== $reference) {
            $this->music?->forget($reference);
        }
    }

    /**
     * The entry as a member gives it, with the agreement of the guardian only when the team confirmed it already, and
     * whether it is to confirm.
     *
     * @return array{Entry, bool}
     */
    private function said(Entry $entry, ?Entry $kept): array
    {
        if (!$entry->minor || !$entry->guardianConsent || ($kept instanceof Entry && $kept->guardianConsent && $this->asksNoMore($entry, $kept))) {
            return [$entry, false];
        }

        return [$entry->withMinor(false), true];
    }

    /**
     * Whether what was agreed for an entry covers it as corrected: nobody joins it, and nobody else sees its photos.
     */
    private function asksNoMore(Entry $entry, Entry $kept): bool
    {
        $reach = array_column(PhotoConsent::cases(), 'value');

        return [] === array_diff($entry->contestants, $kept->contestants)
            && array_search($entry->photos->value, $reach, true) <= array_search($kept->photos->value, $reach, true);
    }

    /**
     * The entry goes to its first contestant left when who registered it leaves.
     */
    private static function without(Show $show, Entry $entry, string $person): Show
    {
        $left = array_values(array_filter($entry->contestants, static fn (string $other): bool => $other !== $person));

        if ([] === $left) {
            return $show->withRegistrations($show->registrations->withdraw($entry->id), $show->registrants);
        }

        $registrants = $show->registrants;

        if ($show->isRegistrant($entry->id, $person)) {
            $registrants[$entry->id] = $left[0];
        }

        $others = Entry::restore($entry->id, $entry->division, $left, $entry->character, $entry->source, $entry->stageSeconds, $entry->music, $entry->photos, $entry->minor, $entry->guardianConsent);
        $show = self::replaced($show, $others);

        return $show->withRegistrations($show->registrations, $registrants);
    }

    private static function replaced(Show $show, Entry $entry): Show
    {
        $entries = array_map(static fn (Entry $other): Entry => $other->id === $entry->id ? $entry : $other, $show->registrations->all());

        return $show->withRegistrations($show->rebuilt($show->contest, $entries), $show->registrants);
    }
}
