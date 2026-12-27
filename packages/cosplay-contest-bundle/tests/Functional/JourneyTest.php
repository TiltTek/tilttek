<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Stage;
use Tilttek\CosplayContestBundle\Tests\Functional\App\Log;
use Tilttek\CosplayContestBundle\Tests\Functional\App\TestKernel;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Access;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Listener;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Music;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversNothing]
final class JourneyTest extends ScreensTestCase
{
    public function testAContestFromItsOpeningToItsAwards(): void
    {
        $this->service(Access::class)->contests[] = 'new';
        $this->as('tess');
        $this->open('/new');
        $said = $this->press('Save', [
            'contest[id]' => 'new', 'contest[name]' => 'New <i>', 'contest[opens]' => '2026-04-01T00:00', 'contest[closes]' => '2026-06-01T00:00',
            'contest[judgingOpens]' => '2026-06-02T10:00', 'contest[judgingCloses]' => '2026-06-02T12:00', 'contest[voteOpens]' => '2026-06-02T10:00', 'contest[voteCloses]' => '2026-06-02T14:00', 'contest[showAt]' => '2026-06-02T15:00',
            'contest[divisions][0][label]' => 'Solo', 'contest[divisions][0][capacity]' => '2', 'contest[published]' => '1',
        ]);
        self::assertStringContainsString('New <i>', $said);
        $division = $this->show('new')->contest->divisions[0]->id;

        foreach (['ada' => 'Fox', 'cleo' => 'Owl', 'dan' => 'Elf'] as $member => $character) {
            $this->as($member);
            $this->open('/contest/new/enter');
            $this->press('Enter', ['entry[division]' => $division, 'entry[character]' => $character, 'entry[source]' => 'Work']);
        }

        self::assertStringContainsString('On the waitlist', $this->main());
        [$fox] = $this->show('new')->registrations->all();
        $this->as('ada');
        $this->open('/contest/new/entry/'.$fox->id);
        self::assertStringContainsString('tick the box', $this->send('/contest/new/entry/'.$fox->id.'/withdraw'));
        $this->send('/contest/new/entry/'.$fox->id.'/withdraw', ['confirm' => '1']);
        self::assertCount(2, $this->show('new')->registrations->registered());

        $this->as('tess');
        $this->send('/contest/new/order/draw', ['seed' => 'seed', 'break' => '60']);
        $this->send('/contest/new/order/move', ['entry' => $this->show('new')->order?->ids()[1], 'position' => '1']);
        $this->send('/contest/new/order/publish', ['published' => '1']);

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $this->send('/contest/new/judge', ['division' => $division, 'person' => $judge]);
        }

        $this->judging();
        $owl = $this->show('new')->registrations->registered()[0]->id;

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $this->as($judge);
            $this->open('/contest/new/jury/'.$owl);
            $this->press('Save the scores', array_combine(array_map(static fn (string $criterion): string => 'score['.$criterion.']', array_keys(Site::grid(8))), Site::grid(8)));
        }

        $this->as(null);
        self::assertStringContainsString('Owl', $this->open('/contest/new'));

        foreach (['badge-7', 'again-8'] as $badge) {
            $this->open('/contest/new/vote?badge='.$badge);
            self::assertStringContainsString('Saved', $this->press('Vote', ['entry' => $owl]));
            self::assertStringNotContainsString($badge, $this->client->getRequest()->getUri());
        }

        $this->as('tess');
        self::assertStringContainsString('once the judging and the vote are over', $this->send('/contest/new/awards/announce'));
        $this->at('2026-06-02 14:00');
        $this->open('/contest/new/awards');
        $said = $this->press('Announce the awards');
        self::assertStringContainsString('Owl', $said);
        self::assertSelectorExists('[data-celebration-autoplay-value="true"]');
        $this->as(null);
        self::assertStringContainsString('Best in show', $this->open('/contest/new'));
        self::assertSelectorExists('[data-celebration-autoplay-value="false"]');
        $this->as('tess');
        $this->send('/contest/new/awards/retract');
        self::assertNull($this->show('new')->awards);
        $this->send('/contest/new/delete', ['confirm' => '1']);
        self::assertSame(404, $this->answer('/contest/new'));
    }

    public function testAFormSentTwiceMakesOneEntry(): void
    {
        $this->as('dan');
        $this->open('/contest/gala/enter');
        $form = $this->client->getCrawler()->selectButton('Enter')->form(['entry[division]' => '42', 'entry[character]' => 'Elf', 'entry[source]' => 'Work']);
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(303);
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(303);
        self::assertCount(3, $this->show()->registrations->all());
    }

    /**
     * The minor cannot untick the box to have their photos shown, whatever the form sent.
     */
    public function testAMinorStaysOneUntilTheTeamSaysOtherwise(): void
    {
        $this->as('cleo');
        $this->open('/contest/gala/entry/e-2');
        $this->press('Save', ['entry[minor]' => '1', 'entry[photos]' => 'public']);
        self::assertFalse($this->kept('e-2')->photosShown());

        $this->open('/contest/gala/entry/e-2');
        self::assertStringContainsString('Only the organisers can untick this box', $this->main());
        $fields = $this->client->getCrawler()->selectButton('Save')->form()->getPhpValues();
        self::assertSame(303, $this->answer('/contest/gala/entry/e-2', 'POST', $fields));
        self::assertSame([true, false], [$this->kept('e-2')->minor, $this->kept('e-2')->photosShown()]);

        $this->open('/contest/gala/entry/e-2');
        $this->press('Save', ['entry[guardianConsent]' => '1']);
        self::assertFalse($this->kept('e-2')->photosShown());
        self::assertStringContainsString('The organisers have not confirmed this agreement yet', $this->main());
        self::assertCheckboxChecked('entry[guardianConsent]');

        $this->as('tess');
        self::assertStringContainsString('To confirm with the guardian', $this->open('/contest/gala/desk'));
        self::assertStringContainsString('says that a guardian agrees', $this->open('/contest/gala/entry/e-2'));
        self::assertCheckboxNotChecked('entry[guardianConsent]');
        $this->press('Save', ['entry[character]' => 'Another fox']);
        self::assertSame([false, ['e-2']], [$this->kept('e-2')->photosShown(), $this->show()->unconfirmed]);
        $this->press('Save', ['entry[guardianConsent]' => '1']);
        self::assertTrue($this->kept('e-2')->photosShown());
        self::assertStringNotContainsString('To confirm with the guardian', $this->open('/contest/gala/desk'));

        $this->open('/contest/gala/entry/e-2');
        $this->client->submitForm('Save', ['entry[minor]' => false]);
        self::assertResponseStatusCodeSame(422);
        $this->open('/contest/gala/entry/e-2');
        $this->press('Save', ['entry[minor]' => false, 'entry[guardianConsent]' => false]);
        self::assertFalse($this->kept('e-2')->minor);
    }

    public function testAFormOpenedBeforeSomebodyLeftDoesNotPutThemBack(): void
    {
        $this->as('ada');
        $this->open('/contest/gala/entry/e-1');
        $form = $this->client->getCrawler()->selectButton('Save')->form(['entry[character]' => 'Changed']);
        $this->as('bob');
        $this->send('/contest/gala/entry/e-1/leave');
        $this->as('ada');
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Somebody changed this', $this->main());
        self::assertSame(['ada'], $this->kept()->contestants);

        $fields = $form->getPhpValues();
        self::assertIsArray($fields['entry']);
        unset($fields['entry']['seen']);
        self::assertSame(422, $this->answer('/contest/gala/entry/e-1', 'POST', $fields));
    }

    public function testTheSettingsOfTwoOrganisers(): void
    {
        $this->as('tess');
        $this->open('/contest/gala/settings');
        $form = $this->client->getCrawler()->selectButton('Save')->form(['contest[name]' => 'Mine']);
        $this->press('Save', ['contest[name]' => 'Theirs']);
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Theirs', $this->show()->contest->name);
    }

    /**
     * PHP drops the fields past `max_input_vars` without a word: the token comes last, so that a form cut short changes
     * nothing.
     */
    public function testAFormCutShortChangesNothing(): void
    {
        $this->as('tess');

        foreach (['/contest/gala/settings' => 'contest', '/contest/gala/entry/e-1' => 'entry', '/new' => 'contest'] as $page => $name) {
            $before = [$this->show(), $this->service(ShowStore::class)->count(false)];
            $this->open($page);
            $fields = $this->client->getCrawler()->selectButton('Save')->form()->getPhpValues();
            self::assertIsArray($fields[$name]);
            self::assertSame('_token', array_key_last($fields[$name]));

            foreach (range(1, \count($fields[$name]) - 1) as $kept) {
                self::assertSame(422, $this->answer($page, 'POST', [$name => \array_slice($fields[$name], 0, $kept)]));
            }

            self::assertEquals($before, [$this->show(), $this->service(ShowStore::class)->count(false)]);
        }
    }

    public function testAForgedFieldIsRefused(): void
    {
        $this->as('dan');
        $this->open('/contest/gala/enter');
        $fields = $this->client->getCrawler()->selectButton('Enter')->form(['entry[division]' => '42', 'entry[character]' => 'Elf', 'entry[source]' => 'Work'])->getPhpValues();
        self::assertIsArray($fields['entry']);

        foreach ([['people' => ['jo']], ['people' => 'x'], ['division' => 'ghost'], ['character' => ['x']], ['character' => "E\0lf"], ['guardianConsent' => '1'], ['organizes' => '1']] as $forged) {
            self::assertSame(422, $this->answer('/contest/gala/enter', 'POST', ['entry' => $forged + $fields['entry']]), json_encode($forged, \JSON_THROW_ON_ERROR));
        }

        self::assertCount(2, $this->show()->registrations->all());
        $this->as('tess');
        $this->open('/contest/gala/settings');
        $this->client->submitForm('Save', ['contest[divisions][1][id]' => 'forged']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['solo', '42'], array_map(static fn (Division $division): string => $division->id, $this->show()->contest->divisions));
        self::assertStringContainsString('cannot be a judge', $this->send('/contest/gala/judge', ['division' => '42', 'person' => 'ada']));
        self::assertSame(404, $this->answer('/contest/gala/judge', 'POST', ['_token' => $this->token(), 'division' => 'ghost', 'person' => 'jo']));
    }

    public function testTheMusicIsHeardByTheTeam(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'music');
        file_put_contents($path, 'RIFF'.pack('V', 36).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8_000, 8_000, 1, 8).'data'.pack('V', 0));
        $this->as('ada');
        $this->open('/contest/gala/entry/e-1');
        $form = $this->client->getCrawler()->selectButton('Save')->form();
        $this->client->request('POST', '/contests/contest/gala/entry/e-1', $form->getPhpValues(), ['entry' => ['file' => new UploadedFile($path, 'song.wav', 'audio/wav', test: true)]]);
        self::assertResponseStatusCodeSame(303);
        self::assertSame('music-1', $this->kept()->music);
        $this->open('/contest/gala/entry/e-1');
        self::assertStringNotContainsString('/files/music-1', $this->html());
        $this->as('tess');
        $this->open('/contest/gala/entry/e-1');
        self::assertSelectorExists('a[href="/files/music-1"]');
        $this->press('Save', ['entry[withoutMusic]' => '1']);
        self::assertSame([null, []], [$this->kept()->music, $this->service(Music::class)->files]);
        unlink($path);
    }

    public function testAListenerThatFailsIsLoggedAndTheMemberIsAnswered(): void
    {
        $this->service(Listener::class)->fails = true;
        $this->as('bob');
        self::assertStringContainsString('Saved', $this->send('/contest/gala/entry/e-1/leave'));
        $this->as('cleo');
        $this->send('/contest/gala/entry/e-2/withdraw', ['confirm' => '1']);
        self::assertCount(1, $this->show()->registrations->all());
        self::assertSame(['error: A listener of the event {event} of the costume contests failed.'], $this->service(Log::class, 'logger')->lines);
    }

    public function testTheVoteOfABadge(): void
    {
        $this->judging();
        $this->open('/contest/gala/vote?badge='.rawurlencode('"><script>'));
        self::assertStringNotContainsString('"><script>', $this->html());
        self::assertSame('same-origin', $this->client->getResponse()->headers->get('Referrer-Policy'));
        self::assertSelectorExists('input[value="\"><script>"]');
        $this->open('/contest/gala/vote?badge=%FF'.str_repeat('a', 400));
        self::assertStringContainsString('No badge has this code', $this->send('/contest/gala/vote/cast', ['badge' => 'nobody', 'entry' => 'e-1']));
        self::assertStringContainsString('Saved', $this->send('/contest/gala/vote/cast', ['badge' => ' badge-7 ', 'entry' => 'e-1']));
        self::assertStringContainsString('already voted', $this->send('/contest/gala/vote/cast', ['badge' => 'again-7', 'entry' => 'e-2']));
        self::assertStringContainsString('it is yours', $this->send('/contest/gala/vote/cast', ['badge' => 'badge-ada', 'entry' => 'e-1']));
        self::assertStringContainsString('it is yours', $this->send('/contest/gala/vote/cast', ['badge' => 'badge-8', 'entry' => 'ghost']));
        $this->at('2026-06-02 14:00');
        self::assertStringContainsString('not open', $this->send('/contest/gala/vote/cast', ['badge' => 'badge-9', 'entry' => 'e-1']));
        self::assertCount(1, [...$this->service(ShowStore::class)->votes('gala')]);
    }

    public function testAJudgeWhoKnowsAContestant(): void
    {
        $this->as('jo');
        self::assertStringContainsString('Saved', $this->send('/contest/gala/jury/e-1/recuse'));
        self::assertStringContainsString('left to the other judges', $this->main());
        self::assertSame(404, $this->answer('/contest/gala/jury/e-1'));
        $this->judging();
        $this->service(JuryRoom::class)->score('gala', 'e-2', 'jo', Site::grid(5));
        self::assertStringContainsString('already scored', $this->send('/contest/gala/jury/e-2/recuse'));
        $this->open('/contest/gala/jury/e-2');
        $this->refused('Save the scores', ['score['.array_key_first(Site::grid(1)).']' => '11']);
        self::assertSame(Site::grid(5), $this->show()->scores['e-2']['jo']->scores);
        $this->at('2026-06-02 12:00');
        self::assertStringContainsString('not open', $this->open('/contest/gala/jury/e-2'));
    }

    public function testDivisionsThatLookAlikeKeepTheirEntries(): void
    {
        $this->service(Access::class)->contests[] = 'like';
        $this->service(ShowStore::class)->create(new Show(Registrations::of(Site::contest('like', [new Division('1', 'First'), new Division('01', 'Second')])), Site::timetable(), true));

        foreach (['1' => 'dan', '01' => 'ada'] as $division => $member) {
            $this->service(Registry::class)->register('like', Site::entry('e-'.$member, (string) $division, [$member]), $member);
        }

        $this->as('tess');
        $this->open('/contest/like/desk');
        $sections = $this->client->getCrawler()->filter('main section')->each(static fn (Crawler $node): string => $node->filter('table')->text());
        self::assertStringContainsString('Dan', $sections[0]);
        self::assertStringNotContainsString('Ada', $sections[0]);
        self::assertStringContainsString('Ada', $sections[1]);
    }

    public function testTheListInPages(): void
    {
        for ($number = 1; $number <= 30; ++$number) {
            $rules = Site::contest('c-'.$number);
            $this->service(ShowStore::class)->create(new Show(Registrations::of(new Contest($rules->id, 'Contest '.$number, $rules->divisions, $rules->opens, $rules->closes)), published: true));
        }

        $this->as(null);
        $this->open('/?page=2');
        self::assertSelectorCount(6, 'main > ul > li');

        foreach (['1000000', '99999999999999999999'] as $page) {
            self::assertStringContainsString('Page 2 of 2', $this->open('/?page='.$page));
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function locales(): iterable
    {
        yield 'English' => ['en'];
        yield 'French' => ['fr'];
    }

    #[DataProvider('locales')]
    public function testEveryPageInEveryState(string $locale): void
    {
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', $locale);
        $registry = $this->service(Registry::class);
        $registry->configure(Site::contest(perPerson: 3), Site::timetable(), true, true);

        foreach (['dan', 'eve', 'fay'] as $member) {
            $registry->register('gala', Site::entry('e-'.$member, 'solo', [$member], PhotoConsent::Contest), $member);
        }

        $pages = ['/' => ['tess', null], '/new' => ['tess'], '/contest/gala' => ['ada', 'tess', null], '/contest/gala/enter' => ['ada'], '/contest/gala/entry/e-1' => ['ada', 'tess'], '/contest/gala/vote' => [null], '/contest/gala/jury' => ['jo'], '/contest/gala/jury/e-1' => ['jo'], '/contest/gala/desk' => ['tess'], '/contest/gala/settings' => ['tess'], '/contest/gala/order' => ['tess'], '/contest/gala/awards' => ['tess'], '/contest/draft' => ['tess'], '/contest/draft/desk' => ['tess'], '/contest/draft/awards' => ['tess']];
        $visit = function (string $gone = '-') use ($pages, $locale): void {
            foreach (array_filter($pages, static fn (string $page): bool => !str_ends_with($page, $gone), \ARRAY_FILTER_USE_KEY) as $page => $members) {
                foreach ($members as $member) {
                    $this->as($member);
                    $words = $this->open($page);
                    // A key shown as it is has no text.
                    self::assertDoesNotMatchRegularExpression('/\b(?:[a-z_]+\.)+[a-z_]{3,}\b/', $words, $page);
                    self::assertSame($locale, $this->client->getCrawler()->filter('html')->attr('lang'));
                    self::assertSelectorCount(1, 'h1');
                    self::assertSame(trim($this->client->getCrawler()->filter('h1')->text()), trim($this->client->getCrawler()->filter('title')->text()));
                    $ids = $this->client->getCrawler()->filter('[id]')->each(static fn (Crawler $node): string => (string) $node->attr('id'));
                    self::assertSame(array_unique($ids), $ids, $page);
                    self::assertSelectorNotExists('script, [style], [onclick]');
                }
            }
        };
        $visit();
        $this->service(Stage::class)->draw('gala', 'seed', 60);
        $this->service(Stage::class)->publish('gala', true);
        $registry->withdraw('gala', 'e-dan');
        $this->judging();
        $visit();

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $this->service(JuryRoom::class)->score('gala', 'e-1', $judge, Site::grid('jo' === $judge ? 7 : 9));
        }

        $this->send('/contest/gala/vote/cast', ['badge' => 'badge-7', 'entry' => 'e-1']);
        $this->at('2026-06-02 14:00');
        $visit();
        $this->as('tess');
        self::assertStringContainsString('fr' === $locale ? '83,3 %' : '83.3%', $this->open('/contest/gala/awards'));
        $this->send('/contest/gala/awards/announce');
        $registry->withdraw('gala', 'e-1');
        $visit('/e-1');
    }

    public function testThePagesDrawTheRecipesDeclared(): void
    {
        $called = [];

        foreach ((array) glob(__DIR__.'/../../templates/*.twig') as $template) {
            preg_match_all("/phil_ux_kit\\('(\\w+)/", (string) file_get_contents((string) $template), $matches);
            $called = [...$called, ...array_map(strtolower(...), $matches[1])];
        }

        $called = array_values(array_unique($called));
        sort($called);
        self::assertSame($called, TestKernel::recipes());
    }
}
