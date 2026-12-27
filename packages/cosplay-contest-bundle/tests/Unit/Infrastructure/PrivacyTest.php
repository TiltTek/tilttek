<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure;

use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContestBundle\Infrastructure\Privacy\CosplayContestPrivacy;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(CosplayContestPrivacy::class)]
final class PrivacyTest extends TestCase
{
    public function testAMemberReadsWhatTheyDid(): void
    {
        $site = $this->site();
        $ada = DataSubject::fromString('ada');
        $consents = ['photos' => 'public', 'minor' => true, 'guardian_consent' => false, 'guardian_consent_to_confirm' => false];
        $entry = ['id' => 'e-1', 'division' => 'Group', 'status' => 'registered', 'character' => 'Character e-1', 'work' => 'Work', 'contestants' => 2, 'stage_seconds' => 60, 'music' => 'music-1'];

        self::assertSame('tilttek_cosplay_contest', $this->privacy($site)->module()->value);
        self::assertSame(['contests' => [['id' => 'gala', 'name' => 'Gala', 'entries' => [[...$entry, ...$consents, 'registered_by_them' => true]], 'judge_of' => [], 'scores_given' => [], 'recusals' => []]]], $this->privacy($site)->export($ada));
        // A group may hold a minor who is somebody else: only who gave the agreements reads them.
        self::assertSame([[...$entry, 'registered_by_them' => false]], $this->contest($site, 'bob')['entries']);
        $judge = $this->contest($site, 'jo');
        self::assertSame([[], ['Solo', 'Group'], [['entry' => 'e-1', 'scores' => Site::grid(5), 'given_at' => '2026-06-02T11:00:00+00:00']], ['e-2']], [$judge['entries'], $judge['judge_of'], $judge['scores_given'], $judge['recusals']]);
        self::assertSame([], $this->privacy($site)->export(DataSubject::fromString('Ada')));

        // Alone at last in an entry somebody else registered, the agreements are about them.
        $site->registry->correct('gala', Site::entry('e-2', people: ['dan']), true);
        self::assertSame('none', $this->contest($site, 'dan')['entries'][0]['photos'] ?? null);
    }

    public function testAnErasedMemberIsNowhere(): void
    {
        $site = $this->site();
        $site->clock->modify('2026-05-01 UTC');
        $site->open(Site::contest('other'));
        $site->enter('e-1', contest: 'other');
        $site->jury->seat('other', '42', 'ada', true);
        $site->listener->fails = true;
        $report = $this->privacy($site)->erase(DataSubject::fromString('ada'));

        self::assertSame([], $site->shows->of('ada'));
        self::assertSame([['e-1' => 'registered', 'e-2' => 'registered'], []], [$site->statuses(), $site->statuses('other')]);
        self::assertSame(['bob'], $site->show()->registrations->entry('e-1')->contestants);
        self::assertEquals($report, $this->privacy($site)->erase(DataSubject::fromString('ada')));

        $this->privacy($site)->erase(DataSubject::fromString('jo'));
        self::assertSame([[], [], []], [array_filter($site->show()->scores), array_filter($site->show()->judges), array_filter($site->show()->recusals)]);
        self::assertCount(5, $report->effects);
    }

    private function site(): Site
    {
        $site = new Site(Database::sqlite());
        $site->open();
        $site->registry->register('gala', Site::entry('e-1', people: ['ada', 'bob'], photos: PhotoConsent::Public, minor: true), 'ada', new SplFileInfo(__FILE__));
        $site->enter('e-2', 'cleo');
        $site->jury->seat('gala', '42', 'jo', true);
        $site->jury->seat('gala', 'solo', 'jo', true);
        $site->jury->recuse('gala', 'e-2', 'jo');
        $site->judging();
        $site->jury->score('gala', 'e-1', 'jo', Site::grid(5));

        return $site;
    }

    private function privacy(Site $site): CosplayContestPrivacy
    {
        return new CosplayContestPrivacy($site->shows, $site->registry);
    }

    /**
     * @return array{entries: list<array<string, mixed>>, judge_of: list<string>, scores_given: list<mixed>, recusals: list<string>}
     */
    private function contest(Site $site, string $member): array
    {
        /** @var array{contests: list<array{entries: list<array<string, mixed>>, judge_of: list<string>, scores_given: list<mixed>, recusals: list<string>}>} $export */
        $export = $this->privacy($site)->export(DataSubject::fromString($member));

        return $export['contests'][0];
    }
}
