<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Application;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SplFileInfo;
use Throwable;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\RegistrationRefused;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Application\Announcements;
use Tilttek\CosplayContestBundle\Application\Fingerprint;
use Tilttek\CosplayContestBundle\Application\NewId;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\ScoreSheet;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Domain\Event\EntryWithdrawn;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Tests\Functional\App\Log;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(Announcements::class)]
#[CoversClass(ContestNotFound::class)]
#[CoversClass(ContestRefused::class)]
#[CoversClass(Fingerprint::class)]
#[CoversClass(NewId::class)]
#[CoversClass(Registry::class)]
#[CoversClass(Show::class)]
final class RegistryTest extends TestCase
{
    public function testAFullDivisionMakesAWaitlistThatAWithdrawalServes(): void
    {
        $site = $this->site();
        self::assertSame(Status::Registered, $site->enter('e-1', 'ada', 'solo'));
        self::assertSame(Status::Registered, $site->enter('e-2', 'bob', 'solo'));
        self::assertSame(Status::Waitlisted, $site->enter('e-3', 'cleo', 'solo'));
        self::assertSame(['EntryRegistered', 'EntryRegistered', 'EntryRegistered'], $site->listener->names());

        $site->registry->withdraw('gala', 'e-1');

        self::assertSame(['e-2' => 'registered', 'e-3' => 'registered'], $site->statuses());
        self::assertSame(['EntryWithdrawn', 'EntryPromoted'], $site->listener->names());
        $this->assertRefused(UnknownEntry::class, static fn () => $site->registry->withdraw('gala', 'e-1'));
    }

    public function testAFormSentTwiceMakesOneEntryAndKeepsTheFirstFile(): void
    {
        $site = $this->site();
        $site->enter('e-1', music: self::file());
        self::assertSame(['music-1' => 'gala/e-1'], $site->music->files);
        self::assertSame(Status::Registered, $site->enter('e-1', music: self::file()));

        self::assertSame(['music-1' => 'gala/e-1'], $site->music->files);
        self::assertSame('music-1', $site->show()->registrations->entry('e-1')->music);
        self::assertSame(['EntryRegistered'], $site->listener->names());

        // Sent again without a file, the first one stays; the key of somebody else is refused with its file.
        $site->enter('e-1');
        $this->assertRefused(RegistrationRefused::class, static fn (): Status => $site->enter('e-1', 'bob', music: self::file()));
        self::assertSame(['music-1' => 'gala/e-1'], $site->music->files);
    }

    public function testTheSameKeyInTwoContestsMakesTwoEntries(): void
    {
        $site = $this->site();
        $site->open(Site::contest('other'));
        $site->enter('e-1');
        $site->enter('e-1', contest: 'other');

        self::assertSame([['e-1'], ['e-1']], [array_keys($site->statuses()), array_keys($site->statuses('other'))]);
    }

    public function testAPersonHasNoMoreEntriesThanAllowedInAGroupEither(): void
    {
        $site = $this->site();
        $site->enter('e-1', people: ['ada', 'bob']);

        $this->assertRefused(RegistrationRefused::class, static fn (): Status => $site->enter('e-2', 'bob'));
        $site->enter('e-3', 'cleo');
        $this->assertRefused(InvalidCosplayContest::class, static fn () => $site->registry->correct('gala', Site::entry('e-3', people: ['cleo', 'ada']), true));
        self::assertSame(['cleo'], $site->show()->registrations->entry('e-3')->contestants);
    }

    public function testAListenerThatFailsLeavesTheChangeAndTheOthersToldOnce(): void
    {
        $log = new Log();
        $site = new Site(Database::sqlite(), $log);
        $site->open();
        $site->listener->fails = true;
        $site->enter('e-1', music: self::file());
        $site->enter('e-2', 'ada2', people: ['bob']);
        $site->registry->configure(Site::contest(perPerson: 2), Site::timetable(), true, true);
        $site->enter('e-3', 'bob', music: self::file());
        self::assertCount(2, $site->music->files);
        $site->listener->names();

        // Everything of a member goes, though the first event finds a listener down.
        $site->registry->forget('gala', 'bob');
        self::assertSame(['EntryWithdrawn', 'EntryWithdrawn'], $site->listener->names());
        self::assertSame(['e-1' => 'registered'], $site->statuses());
        self::assertSame(['music-1' => 'gala/e-1'], $site->music->files);
        self::assertSame(array_fill(0, 5, 'error: A listener of the event {event} of the costume contests failed.'), $log->lines);
        self::assertInstanceOf(RuntimeException::class, $log->contexts[4]['exception'] ?? null);
        self::assertSame(EntryWithdrawn::class, $log->contexts[4]['event'] ?? null);

        // Without a logger, it is only passed over.
        $quiet = $this->site();
        $quiet->listener->fails = true;
        self::assertSame(Status::Registered, $quiet->enter('e-1'));
    }

    public function testACorrectionKeepsThePlaceAndTheMusicUnlessAsked(): void
    {
        $site = $this->site();
        $site->enter('e-1', division: 'solo', music: self::file());
        $site->enter('e-2', 'bob', 'solo');
        $site->enter('e-3', 'cleo', 'solo');

        $site->registry->correct('gala', Site::entry('e-1', 'solo', photos: PhotoConsent::Public)->withMusic('forged'), false);

        $kept = $site->show()->registrations->entry('e-1');
        self::assertSame(['music-1', PhotoConsent::Public], [$kept->music, $kept->photos]);
        self::assertSame(['e-1' => 'registered', 'e-2' => 'registered', 'e-3' => 'waitlisted'], $site->statuses());

        $site->registry->correct('gala', Site::entry('e-1', 'solo'), false, self::file());
        self::assertSame(['music-2' => 'gala/e-1'], $site->music->files);
        self::assertSame('music-2', $site->show()->registrations->entry('e-1')->music);

        $site->registry->correct('gala', Site::entry('e-1', 'solo'), false, null, true);
        self::assertSame([null, null], [$site->music->url('music-2'), $site->show()->registrations->entry('e-1')->music]);

        // A division is chosen once; a refused correction forgets its file.
        $this->assertRefused(UnknownEntry::class, static fn () => $site->registry->correct('gala', Site::entry('e-1'), false, self::file()));
        self::assertSame([], $site->music->files);
    }

    public function testTheMusicOfAnotherCorrectionIsNotLost(): void
    {
        $site = $this->site();
        $site->enter('e-1', music: self::file());

        $opened = $site->show()->registrations->entry('e-1');
        $site->registry->correct('gala', $opened, false, self::file());
        $site->registry->correct('gala', $opened, false);

        self::assertSame('music-2', $site->show()->registrations->entry('e-1')->music);
        self::assertSame(['music-2' => 'gala/e-1'], $site->music->files);
    }

    public function testOnceClosedOnlyAnOrganiserCorrects(): void
    {
        $site = $this->site();
        $site->enter('e-1');
        $site->clock->modify('2026-06-01 UTC');

        $this->assertReason('closed', static fn () => $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Contest), false));
        self::assertSame(PhotoConsent::None, $site->show()->registrations->entry('e-1')->photos);
        $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Contest), true);
        self::assertSame(PhotoConsent::Contest, $site->show()->registrations->entry('e-1')->photos);
        $this->assertRefused(RegistrationRefused::class, static fn (): Status => $site->enter('e-2', 'bob'));
    }

    /**
     * Unticking the box would show the photos of a minor without the agreement of a guardian.
     */
    public function testOnlyAnOrganiserSaysThatAnEntryHasNoMinorAnyMore(): void
    {
        $site = $this->site();
        $site->registry->register('gala', Site::entry('e-1', photos: PhotoConsent::Public, minor: true), 'ada');

        $shown = static fn (): bool => $site->show()->registrations->entry('e-1')->photosShown();
        self::assertFalse($shown());

        $this->assertReason('minor', static fn () => $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Public), false));
        self::assertFalse($shown());

        $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Public, minor: true, guardian: true), true);
        self::assertTrue($shown());
        $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Public, minor: true), false);
        self::assertFalse($shown());
        $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Public), true);
        self::assertTrue($shown());
    }

    /**
     * Who registers may be the minor: the photos wait until the team has checked with the guardian.
     */
    public function testTheTeamConfirmsTheAgreementOfTheGuardian(): void
    {
        $site = $this->site();
        $agreed = static fn (array $people = ['ada', 'bob'], PhotoConsent $photos = PhotoConsent::Contest, bool $guardian = true): Entry => Site::entry('e-1', people: $people, photos: $photos, minor: true, guardian: $guardian);
        $state = static fn (): array => [$site->show()->registrations->entry('e-1')->photosShown(), $site->show()->unconfirmed];
        [$waiting, $confirmed, $refused] = [[false, ['e-1']], [true, []], [false, []]];

        $site->registry->register('gala', $agreed(), 'ada');
        self::assertSame($waiting, $state());
        // The registration sent again changes nothing.
        $site->registry->register('gala', $agreed(), 'ada');
        self::assertSame($waiting, $state());

        foreach ([
            'said again' => [$agreed(), false, $waiting],
            'the team changes something else' => [$agreed(guardian: false), true, $waiting],
            'taken back' => [$agreed(guardian: false), false, $refused],
            'said once more' => [$agreed(), false, $waiting],
            'confirmed' => [$agreed(), true, $confirmed],
            'kept through a correction' => [$agreed(), false, $confirmed],
            'fewer people' => [$agreed(['ada']), false, $confirmed],
            'no photo any more' => [$agreed(['ada'], PhotoConsent::None), false, $refused],
            'photos again' => [$agreed(['ada']), false, $waiting],
            'confirmed again' => [$agreed(['ada']), true, $confirmed],
            'photos seen by more people' => [$agreed(['ada'], PhotoConsent::Public), false, $waiting],
            'confirmed for everybody' => [$agreed(['ada'], PhotoConsent::Public), true, $confirmed],
            'photos seen by fewer people' => [$agreed(['ada']), false, $confirmed],
            'somebody else in the group' => [$agreed(['ada', 'bob']), false, $waiting],
            'confirmed for both' => [$agreed(), true, $confirmed],
            'withdrawn by the team' => [$agreed(guardian: false), true, $refused],
        ] as $step => [$entry, $byOrganiser, $expected]) {
            $site->registry->correct('gala', $entry, $byOrganiser);
            self::assertSame($expected, $state(), $step);
        }
    }

    public function testAnAgreementToConfirmFollowsItsEntry(): void
    {
        $site = $this->site();
        $site->registry->register('gala', Site::entry('e-2', people: ['cleo'], photos: PhotoConsent::Public, minor: true, guardian: true), 'cleo');
        $site->registry->register('gala', Site::entry('e-1', people: ['ada', 'bob'], photos: PhotoConsent::Public, minor: true, guardian: true), 'ada');
        $site->registry->leave('gala', 'e-1', 'ada');
        $site->judging();
        self::assertSame(['e-1', 'e-2'], $site->show()->unconfirmed);

        // The team says that nobody is a minor: there is nothing left to confirm.
        $site->registry->correct('gala', Site::entry('e-1', people: ['bob'], photos: PhotoConsent::Public), true);
        self::assertSame(['e-2'], $site->show()->unconfirmed);
        $site->registry->withdraw('gala', 'e-2');
        self::assertSame([], $site->show()->unconfirmed);
    }

    public function testTheAgreementsToConfirmAreThoseOfTheEntriesInOrder(): void
    {
        $now = new DateTimeImmutable('2026-05-01 UTC');
        $registrations = Registrations::of(Site::contest())->register(Site::entry('e-2'), $now)->register(Site::entry('e-3', people: ['bob']), $now);
        $show = new Show($registrations, Site::timetable())
            ->withUnconfirmed('e-3', true)->withUnconfirmed('e-1', true)->withUnconfirmed('e-2', true);

        self::assertSame(['e-1', 'e-2', 'e-3'], $show->unconfirmed);
        self::assertSame(['e-2', 'e-3'], $show->withRegistrations($show->registrations, [])->unconfirmed);
        self::assertSame(['e-2', 'e-3'], $show->withUnconfirmed('e-1', false)->unconfirmed);
    }

    public function testAnOldFormNeverPutsBackWhoLeft(): void
    {
        $site = $this->site();
        $site->enter('e-1', people: ['ada', 'bob', 'cleo'], music: self::file());

        $opened = $site->show()->registrations->entry('e-1');
        $seen = Fingerprint::entry($opened);
        $site->registry->leave('gala', 'e-1', 'bob');

        $this->assertReason('changed', static fn () => $site->registry->correct('gala', $opened, true, seen: $seen));
        self::assertSame(['ada', 'cleo'], $site->show()->registrations->entry('e-1')->contestants);

        $now = $site->show()->registrations->entry('e-1');
        $site->registry->correct('gala', Site::entry('e-1', people: ['cleo']), false, seen: Fingerprint::entry($now->withMusic(null)));
        self::assertSame(['cleo'], $site->show()->registrations->entry('e-1')->contestants);
    }

    public function testEachValueOfAnEntryIsInItsFingerprint(): void
    {
        $entry = Site::entry('e-1');
        $others = [
            Site::entry('e-2'), Site::entry('e-1', people: ['bob']), Site::entry('e-1', photos: PhotoConsent::Public), Site::entry('e-1', minor: true),
            Site::entry('e-1', minor: true, guardian: true), $entry->withStageSeconds(61),
            Entry::of('e-1', '42', ['ada'], 'Other', 'Work'), Entry::of('e-1', '42', ['ada'], 'Character e-1', 'Other'),
        ];
        $prints = array_map(Fingerprint::entry(...), [$entry, ...$others]);

        self::assertCount(9, array_unique($prints));
        self::assertSame($prints[0], Fingerprint::entry($entry->withMusic('music')));
        self::assertNotSame($prints[0], Fingerprint::entry($entry, isUnconfirmed: true));
    }

    public function testTheSettingsAnotherOrganiserChangedAreNotPutBack(): void
    {
        $site = $this->site();
        $prints = [Fingerprint::settings($site->show())];
        $rules = Site::contest();
        $later = new DateTimeImmutable('2026-06-01 13:00 UTC');
        $times = Site::timetable();
        $change = static function (Contest $contest, Timetable $timetable, bool $published = true, bool $best = true) use ($site, &$prints): void {
            $site->registry->configure($contest, $timetable, $published, $best, array_last($prints));
            $prints[] = Fingerprint::settings($site->show());
        };
        $change(new Contest('gala', 'Other', $rules->divisions, $rules->opens, $rules->closes), $times);
        $change(new Contest('gala', 'Other', $rules->divisions, $rules->opens, $later), $times);
        $change(new Contest('gala', 'Other', $rules->divisions, $rules->opens, $later, 2), $times);
        $change(new Contest('gala', 'Other', $rules->divisions, $rules->opens, $later, 2, 5), $times);
        $change($rules, new Timetable());
        $change($rules, new Timetable($times->showAt));
        $change($rules, new Timetable($times->showAt), false);
        $change($rules, new Timetable($times->showAt), false, false);

        foreach ([new Division('solo', 'Alone', 2), new Division('solo', 'Solo', 3), new Division('solo', 'Solo', 2, 30), new Division('one', 'Solo', 2)] as $division) {
            $change(Site::contest(divisions: [$division]), new Timetable());
        }

        self::assertCount(13, array_unique($prints));
        $this->assertReason('changed', static fn () => $site->registry->configure($rules, $times, true, true, $prints[0]));
        self::assertSame('one', $site->show()->contest->divisions[0]->id);
        $site->registry->configure($rules, $times, true, true);
        self::assertSame('solo', $site->show()->contest->divisions[0]->id);
    }

    public function testPlacesAddedGoToThoseWaitingAndNoneAreTaken(): void
    {
        $site = $this->site();

        foreach (['ada', 'bob', 'cleo', 'dan'] as $member) {
            $site->enter('e-'.$member, $member, 'solo');
        }

        $with = static fn (?int $capacity): Closure => static fn () => $site->registry->configure(Site::contest(divisions: [new Division('solo', 'Solo', $capacity)]), Site::timetable(), true, true);
        $site->listener->names();
        $with(3)();
        self::assertSame(['e-ada' => 'registered', 'e-bob' => 'registered', 'e-cleo' => 'registered', 'e-dan' => 'waitlisted'], $site->statuses());
        self::assertSame(['EntryPromoted'], $site->listener->names());

        $this->assertRefused(InvalidCosplayContest::class, $with(2));
        $this->assertRefused(InvalidCosplayContest::class, static fn () => $site->registry->configure(Site::contest(divisions: [new Division('other', 'Other')]), Site::timetable(), true, true));
        $with(null)();
        self::assertSame('registered', $site->statuses()['e-dan']);
        self::assertSame(['EntryPromoted'], $site->listener->names());
    }

    public function testLeavingAGroupHandsItToTheFirstLeft(): void
    {
        $site = $this->site();
        $site->registry->register('gala', Site::entry('e-1', people: ['ada', 'bob', 'cleo'], photos: PhotoConsent::Contest, minor: true, guardian: true), 'ada', self::file());
        $site->registry->correct('gala', Site::entry('e-1', people: ['ada', 'bob', 'cleo'], photos: PhotoConsent::Contest, minor: true, guardian: true), true);
        $site->registry->leave('gala', 'e-1', 'cleo');
        self::assertTrue($site->show()->isRegistrant('e-1', 'ada'));

        $site->registry->leave('gala', 'e-1', 'ada');
        $show = $site->show();
        $entry = $show->registrations->entry('e-1');
        self::assertTrue($show->isRegistrant('e-1', 'bob'));
        self::assertSame([['bob'], 'music-1', PhotoConsent::Contest, true, true], [$entry->contestants, $entry->music, $entry->photos, $entry->minor, $entry->guardianConsent]);

        $site->registry->leave('gala', 'e-1', 'bob');
        self::assertSame([[], []], [$site->statuses(), $site->music->files]);
    }

    public function testWhoRegisteredAnEntryOfOthersIsForgottenToo(): void
    {
        $site = $this->site();
        $site->enter('e-1', 'tess', people: ['bob']);
        $site->registry->forget('gala', 'tess');

        self::assertTrue($site->show()->isRegistrant('e-1', 'bob'));
        self::assertSame([], $site->shows->of('tess'));
    }

    public function testADeletedContestForgetsItsMusic(): void
    {
        $site = $this->site();
        $site->enter('e-1', music: self::file());
        $site->enter('e-2', 'bob');
        $site->registry->delete('gala');

        self::assertSame([], $site->music->files);
        $this->assertRefused(ContestNotFound::class, static fn () => $site->registry->delete('gala'));
        // Its file was kept before the contest was found gone.
        $this->assertRefused(ContestNotFound::class, static fn (): Status => $site->enter('e-3', music: self::file()));
        self::assertSame([], $site->music->files);
    }

    public function testAnIdentifierOpensOneContest(): void
    {
        $site = $this->site();
        $this->assertReason('taken', static fn () => $site->registry->open(Site::contest(), new Timetable(), true, true));
        $site->registry->open(Site::contest('new'), new Timetable(), false, false);

        self::assertSame([false, false, true], [$site->show('new')->published, $site->show('new')->bestInShow, $site->show()->bestInShow]);
    }

    public function testAKeyGivesTheSameIdentifier(): void
    {
        $key = NewId::key();
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $key);
        self::assertSame('e-'.$key, NewId::of('e', $key));

        foreach ([null, '', $key.'0', '0'.$key, $key."\n", strtoupper($key).'G', "x\0"] as $forged) {
            self::assertMatchesRegularExpression('/^d-[0-9a-f]{32}$/D', NewId::of('d', $forged));
            self::assertNotSame('d-'.$forged, NewId::of('d', $forged));
        }
    }

    private function site(): Site
    {
        $site = new Site(Database::sqlite());
        $site->open();

        return $site;
    }

    private static function file(): SplFileInfo
    {
        return new SplFileInfo(__FILE__);
    }

    /**
     * @param class-string<Throwable> $class
     * @param Closure(): mixed        $change
     */
    private function assertRefused(string $class, Closure $change): void
    {
        try {
            $change();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);

            return;
        }

        self::fail('The change is refused.');
    }

    /**
     * @param Closure(): mixed $change
     */
    private function assertReason(string $reason, Closure $change): void
    {
        try {
            $change();
        } catch (ContestRefused $contestRefused) {
            self::assertSame($reason, $contestRefused->reason);

            return;
        }

        self::fail('The change is refused.');
    }

    /**
     * A person erased leaves the jury everywhere, and the other judges stay with what they gave.
     */
    public function testAJudgeForgottenLeavesTheOthersInPlace(): void
    {
        $site = $this->site();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $site->jury->seat('gala', '42', $judge, true);
            $site->jury->recuse('gala', 'e-2', $judge);
        }

        $site->judging();
        $site->jury->score('gala', 'e-1', 'jo', Site::grid(5));
        $site->jury->score('gala', 'e-1', 'kim', Site::grid(6));
        $site->jury->score('gala', 'e-1', 'lou', Site::grid(7));
        $site->registry->forget('gala', 'jo');

        $show = $site->show();
        self::assertSame(array_fill(0, 3, ['kim', 'lou']), [$show->judges['42'], array_keys($show->scores['e-1']), $show->recusals['e-2']]);
        self::assertSame([], $site->shows->of('jo'));
    }

    /**
     * The application took its library out: the entries that had a file are still withdrawn.
     */
    public function testAnEntryWithMusicOutlivesTheLibrary(): void
    {
        $site = $this->site();
        $site->enter('e-1', music: self::file());

        new Registry($site->shows, $site->clock, new Announcements($site->listener))->withdraw('gala', 'e-1');
        self::assertSame([], $site->statuses());
    }

    public function testWhatIsKeptOfAnEntryGoesWithIt(): void
    {
        $show = new Show(Registrations::of(Site::contest())->register(Site::entry('e-1'), new DateTimeImmutable('2026-05-01')));
        self::assertSame([false, true, false], [$show->published, $show->bestInShow, $show->orderPublished]);

        $sheet = ['jo' => new ScoreSheet(Site::grid(5), new DateTimeImmutable('2026-06-02'))];
        $kept = $show->withJury([], ['e-1' => $sheet, 'e-2' => $sheet], ['e-1' => ['kim'], 'e-2' => ['kim']])->withRegistrations($show->registrations, ['e-1' => 'ada', 'e-2' => 'bob']);
        self::assertSame([['e-1' => 'ada'], ['e-1' => $sheet], ['e-1' => ['kim']]], [$kept->registrants, $kept->scores, $kept->recusals]);
    }

    /**
     * The fingerprint is that of the moments, whatever the time zone the database or the form gives.
     */
    public function testTheSettingsHaveOneFingerprintInEveryTimeZone(): void
    {
        $rules = Site::contest();
        $print = static fn (DateTimeImmutable $opens, DateTimeImmutable $showAt): string => Fingerprint::settings(new Show(Registrations::of(new Contest('gala', 'Gala', $rules->divisions, $opens, $rules->closes)), new Timetable($showAt)));

        $toronto = $rules->opens->setTimezone(new DateTimeZone('America/Toronto'));
        self::assertSame($print($rules->opens, $rules->opens), $print($toronto, $toronto));
        self::assertNotSame($print($rules->opens, $rules->opens), $print($rules->opens->modify('+1 minute'), $rules->opens));
    }

    public function testARefusalSaysWhy(): void
    {
        self::assertSame(['judging', 'The judges score between the opening and the closing of the judging.'], [ContestRefused::noJudging()->reason, ContestRefused::noJudging()->getMessage()]);
    }
}
