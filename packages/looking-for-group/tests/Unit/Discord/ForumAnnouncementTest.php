<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit\Discord;

use Phil\Listings\Location;
use Phil\Listings\Title;
use Phil\Url\Url;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Discord\ForumAnnouncement;
use Tilttek\LookingForGroup\Discord\ForumTags;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\Values;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(ForumAnnouncement::class)]
#[CoversClass(ForumTags::class)]
#[UsesClass(TableDetails::class)]
#[UsesClass(Values::class)]
#[UsesClass(Seats::class)]
#[UsesClass(PostKind::class)]
#[UsesClass(InvalidPost::class)]
final class ForumAnnouncementTest extends TestCase
{
    private const string SRD = '100000000000000001';

    private const string FATE = '100000000000000002';

    private const string ONLINE = '100000000000000003';

    private const string IN_PERSON = '100000000000000004';

    private const string BEGINNERS = '100000000000000005';

    private const string ONE_SHOT = '100000000000000006';

    private const string CAMPAIGN = '100000000000000007';

    private const string BLADES = '100000000000000008';

    public function testATableIsAnnouncedWithItsDetailsTagsAndLink(): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2', 'fate-core'], ['fr', 'en'], Seats::of(4), true, [SafetyTool::XCard, SafetyTool::LinesAndVeils], format: GameFormat::Campaign);

        $payload = ForumAnnouncement::of(Title::of('@everyone Curse of the dragon'), $details, Location::area('Montréal', '123 rue Saint-Denis'), Url::fromString('https://tables.example/tables/T-1'), $this->tags(), $this->systems(), 'fr')->payload();

        self::assertSame([
            'thread_name' => '@everyone Curse of the dragon',
            'content' => "Systems: SRD 5.2 (fr), fate-core\nLanguages: fr, en\nOpen seats: 4\nWhere: Montréal\nBeginners welcome\nFormat: campaign\nSafety tools: x-card, lines-and-veils\nhttps://tables.example/tables/T-1",
            'applied_tags' => [self::SRD, self::IN_PERSON, self::BEGINNERS, self::CAMPAIGN, self::FATE],
            'allowed_mentions' => ['parse' => []],
        ], $payload);
    }

    public function testPlayersOnlineAreAnnouncedWithoutWhatTheyDidNotSay(): void
    {
        $details = new TableDetails(PostKind::Players, ['srd-5.2'], ['fr'], Seats::of(2), format: GameFormat::OneShot);

        $announcement = ForumAnnouncement::of(Title::of('Two players'), $details, Location::online(), Url::fromString('https://tables.example/p/1'), $this->tags(), $this->systems());

        self::assertSame("Systems: SRD 5.2\nLanguages: fr\nPlayers: 2\nWhere: online\nFormat: one-shot\nhttps://tables.example/p/1", $announcement->content());
        self::assertSame([self::SRD, self::ONLINE, self::ONE_SHOT], $announcement->payload()['applied_tags']);
    }

    public function testBeginnerPlayersAreNamedSo(): void
    {
        $details = new TableDetails(PostKind::Players, ['srd-5.2'], ['fr'], Seats::of(2), true);

        self::assertStringContainsString("\nBeginners\n", ForumAnnouncement::of(Title::of('New'), $details, Location::online(), Url::fromString('https://tables.example/p/1'), new ForumTags(), $this->systems())->content());
    }

    #[TestWith(['[Montréal](https://evil.example/login)', '\[Montréal\]\(https\:\/\/evil\.example\/login\)'])]
    #[TestWith(['https://evil.example', 'https\:\/\/evil\.example'])]
    #[TestWith(['!/ :@ [` {~ 09 AZ az É', '\!\/ \:\@ \[\` \{\~ 09 AZ az É'])]
    public function testTheAreaAMemberWroteShowsAsTextNeverAsALink(string $area, string $shown): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4));

        $content = ForumAnnouncement::of(Title::of('Table'), $details, Location::area($area), Url::fromString('https://tables.example/t/1'), new ForumTags(), $this->systems())->content();

        self::assertSame("Systems: SRD 5.2\nLanguages: fr\nOpen seats: 4\nWhere: ".$shown."\nhttps://tables.example/t/1", $content);
    }

    public function testTheApplicationMayGiveItsOwnContent(): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4));

        $payload = ForumAnnouncement::of(Title::of('Table'), $details, Location::online(), Url::fromString('https://tables.example/t/1'), new ForumTags(), $this->systems())->payload('Places : 4');

        self::assertSame('Places : 4', $payload['content']);
        self::assertSame([], $payload['applied_tags']);
    }

    public function testTheThreadNameAndContentAreCutToDiscordLimitsKeepingTheLink(): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4));
        $url = Url::fromString('https://tables.example/t/1');
        $announcement = ForumAnnouncement::of(Title::of(str_repeat('é', 120)), $details, Location::area(str_repeat('à', 120)), $url, new ForumTags(), $this->systems());

        $payload = $announcement->payload(str_repeat('ô', 2_001));

        self::assertSame(str_repeat('é', 100), $payload['thread_name']);
        self::assertSame(str_repeat('ô', 2_000), $payload['content']);
        self::assertSame(\strlen("Systems: SRD 5.2\nLanguages: fr\nOpen seats: 4\nWhere: ") + 240 + \strlen("\n".$url->toString()), \strlen($announcement->content()));
    }

    public function testALongBodyIsCutBeforeTheLink(): void
    {
        $many = [];
        $names = [];

        foreach (range(1, 8) as $index) {
            $many[] = new GameSystem('system-'.$index, Translations::of(['en' => str_repeat('é', 255)]), new Provenance('Ours', Licence::Owned));
            $names[] = 'system-'.$index;
        }

        $details = new TableDetails(PostKind::Table, $names, ['fr'], Seats::of(4));
        $url = Url::fromString('https://tables.example/t/1');

        $content = ForumAnnouncement::of(Title::of('Many'), $details, Location::online(), $url, new ForumTags(), new Systems(...$many))->content();

        self::assertSame(2_000, mb_strlen($content));
        self::assertStringEndsWith("é\n".$url->toString(), $content);
    }

    public function testTheLinkIsInHttps(): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains('A Discord announcement links to the post in https; "http://tables.example/t/1" is not.');

        ForumAnnouncement::of(Title::of('Table'), new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4)), Location::online(), Url::fromString('http://tables.example/t/1'), new ForumTags(), $this->systems());
    }

    public function testTheFirstSystemPlaceBeginnersAndFormatComeBeforeTheOtherSystemsUpToFiveTags(): void
    {
        $details = new TableDetails(PostKind::Table, ['fate-core', 'srd-5.2', 'blades', 'unknown'], ['fr'], Seats::of(4), true, format: GameFormat::OneShot);

        self::assertSame([self::FATE, self::ONLINE, self::BEGINNERS, self::ONE_SHOT, self::SRD], $this->tags()->for($details, true));
    }

    public function testAMeaningWithoutATagAppliesNoneAndATagAppliesOnce(): void
    {
        $tags = new ForumTags(['srd-5.2' => self::SRD, 'fate-core' => self::SRD], online: self::ONLINE);
        $details = new TableDetails(PostKind::Table, ['blades', 'srd-5.2', 'fate-core'], ['fr'], Seats::of(4), true, format: GameFormat::Campaign);

        self::assertSame([self::SRD], $tags->for($details, false));
        self::assertSame([self::ONLINE, self::SRD], $tags->for($details, true));
    }

    /**
     * @return iterable<string, array{ForumTags|callable(): ForumTags, string}>
     */
    public static function invalidTags(): iterable
    {
        yield 'a system' => [static fn (): ForumTags => new ForumTags(['srd-5.2' => '123']), '123'];
        yield 'online' => [static fn (): ForumTags => new ForumTags(online: '1000000000000000000000'), '1000000000000000000000'];
        yield 'in person' => [static fn (): ForumTags => new ForumTags(inPerson: 'abc'), 'abc'];
        yield 'beginners' => [static fn (): ForumTags => new ForumTags(beginners: '1234567890123456'), '1234567890123456'];
        yield 'one-shot' => [static fn (): ForumTags => new ForumTags(oneShot: "10000000000000000\n"), "10000000000000000\n"];
        yield 'campaign' => [static fn (): ForumTags => new ForumTags(campaign: ''), ''];
    }

    /**
     * @param callable(): ForumTags $tags
     */
    #[DataProvider('invalidTags')]
    public function testATagIsASnowflake(callable $tags, string $id): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A Discord tag is named by its snowflake ID, 17 to 20 digits; "%s" is not one.', $id));

        $tags();
    }

    public function testTheShortestAndLongestSnowflakesAreTags(): void
    {
        $tags = new ForumTags(online: '10000000000000000', inPerson: '10000000000000000000');

        self::assertSame(['10000000000000000'], $tags->for(new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4)), true));
        self::assertSame(['10000000000000000000'], $tags->for(new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4)), false));
    }

    private function tags(): ForumTags
    {
        return new ForumTags(
            ['srd-5.2' => self::SRD, 'fate-core' => self::FATE, 'blades' => self::BLADES],
            self::ONLINE,
            self::IN_PERSON,
            self::BEGINNERS,
            self::ONE_SHOT,
            self::CAMPAIGN,
        );
    }

    private function systems(): Systems
    {
        return new Systems(new GameSystem('srd-5.2', Translations::of(['en' => 'SRD 5.2', 'fr' => 'SRD 5.2 (fr)']), new Provenance('Ours', Licence::Owned)));
    }
}
