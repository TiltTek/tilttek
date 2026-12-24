<?php

declare(strict_types=1);

namespace Tilttek\GmTips\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GmTips\Exception\GmTipsExceptionInterface;
use Tilttek\GmTips\Exception\InvalidTip;
use Tilttek\GmTips\Guard;
use Tilttek\GmTips\Moment;
use Tilttek\GmTips\Situation;
use Tilttek\GmTips\Source;
use Tilttek\GmTips\Tag;
use Tilttek\GmTips\Tip;

#[CoversClass(Guard::class)]
#[CoversClass(Source::class)]
#[CoversClass(Tip::class)]
#[CoversClass(Situation::class)]
#[CoversClass(Tag::class)]
#[CoversClass(InvalidTip::class)]
final class ValuesTest extends TestCase
{
    public function testATipKeepsItsValuesWithEachTagAndMomentOnce(): void
    {
        $source = new Source('A book', 'An author', 'https://example.com/book');
        $tip = new Tip('turn-to-them', 'Turn to them', "Ask.\nWait.", [3 => 'quiet-player', 7 => 'quiet-player', 9 => 'new-player'], [Moment::Play, Moment::Opening, Moment::Play], [$source]);

        self::assertSame(['turn-to-them', 'Turn to them', "Ask.\nWait."], [$tip->id, $tip->title, $tip->advice]);
        self::assertSame(['quiet-player', 'new-player'], $tip->tags);
        self::assertSame([Moment::Play, Moment::Opening], $tip->moments);
        self::assertSame([$source], $tip->sources);
        self::assertSame(['A book', 'An author', 'https://example.com/book'], [$source->title, $source->author, $source->url]);
    }

    public function testATipWithoutMomentsFitsAnyMoment(): void
    {
        $anytime = new Tip('anytime', 'Anytime', 'Advice.', ['discomfort']);
        $during = new Tip('during', 'During', 'Advice.', ['discomfort'], [Moment::Play, Moment::Closing]);

        foreach (Moment::cases() as $moment) {
            self::assertTrue($anytime->fits($moment));
            self::assertSame(\in_array($moment, [Moment::Play, Moment::Closing], true), $during->fits($moment));
        }

        self::assertSame([], $anytime->moments);
        self::assertSame([], $anytime->sources);
    }

    public function testATipGivesItsTagsAmongThoseOfASituationInItsOwnOrder(): void
    {
        $tip = new Tip('tip', 'Tip', 'Advice.', ['a', 'b', 'c']);

        self::assertSame(['a', 'c'], $tip->tagsAmong(['c', 'z', 'a']));
        self::assertSame([], $tip->tagsAmong(['z']));
    }

    public function testASourceMayHaveNoLink(): void
    {
        self::assertNull(new Source('A book', 'An author')->url);
        self::assertSame('HTTP://EXAMPLE.COM', new Source('A book', 'An author', 'HTTP://EXAMPLE.COM')->url);
        self::assertSame('http://a/'.str_repeat('b', Guard::MAX_URL_BYTES - 9), new Source('A book', 'An author', 'http://a/'.str_repeat('b', Guard::MAX_URL_BYTES - 9))->url);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badLinks(): iterable
    {
        yield 'script' => ['javascript:alert(1)'];
        yield 'no host' => ['https://'];
        yield 'path for host' => ['https:///path'];
        yield 'space' => ['https://example.com/a b'];
        yield 'text before' => ['see https://example.com'];
        yield 'line after' => ["https://example.com\n"];
        yield 'too long' => ['http://a/'.str_repeat('b', Guard::MAX_URL_BYTES - 8)];
    }

    #[DataProvider('badLinks')]
    public function testASourceRefusesALinkThatIsNotAWebAddress(string $url): void
    {
        $this->expectExceptionObject(InvalidTip::because('The link of a source is an http or https URL of at most 2048 bytes, without spaces.'));

        new Source('A book', 'An author', $url);
    }

    public function testATitleOrAnAuthorIsOneLineOfText(): void
    {
        $longest = str_repeat('é', 127).'e';

        self::assertSame($longest, new Source($longest, 'An author')->title);

        try {
            new Source('A book', $longest.'e');
            self::fail('An author of 256 bytes was accepted.');
        } catch (InvalidTip $invalidTip) {
            self::assertSame('The author of a source is a UTF-8 text of 1 to 255 bytes, not blank.', $invalidTip->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => [" \t\n"];
        yield 'not UTF-8' => ["Ask\xFF"];
        yield 'too long' => [str_repeat('a', Guard::MAX_ADVICE_BYTES + 1)];
    }

    #[DataProvider('badTexts')]
    public function testATipRefusesABadAdvice(string $advice): void
    {
        $this->expectExceptionObject(InvalidTip::because('The advice of a tip is a UTF-8 text of 1 to 4096 bytes, not blank.'));

        new Tip('tip', 'Tip', $advice, ['tag']);
    }

    public function testATipTakesTheLongestAdvice(): void
    {
        $advice = str_repeat('a', Guard::MAX_ADVICE_BYTES);

        self::assertSame($advice, new Tip('tip', 'Tip', $advice, ['tag'])->advice);
    }

    public function testATipRefusesABlankTitle(): void
    {
        $this->expectExceptionObject(InvalidTip::because('The title of a tip is a UTF-8 text of 1 to 255 bytes, not blank.'));

        new Tip('tip', ' ', 'Advice.', ['tag']);
    }

    public function testASourceRefusesABlankTitle(): void
    {
        $this->expectExceptionObject(InvalidTip::because('The title of a source is a UTF-8 text of 1 to 255 bytes, not blank.'));

        new Source('', 'An author');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function goodSlugs(): iterable
    {
        yield 'one letter' => ['a'];
        yield 'digits' => ['42'];
        yield 'words' => ['quiet-player-2'];
        yield 'longest' => [str_repeat('a', Guard::MAX_SLUG_BYTES)];
    }

    #[DataProvider('goodSlugs')]
    public function testAnIdentifierIsASlug(string $id): void
    {
        self::assertSame($id, new Tip($id, 'Tip', 'Advice.', [$id])->id);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badSlugs(): iterable
    {
        yield 'empty' => [''];
        yield 'uppercase' => ['Quiet'];
        yield 'space' => ['quiet player'];
        yield 'leading hyphen' => ['-quiet'];
        yield 'trailing hyphen' => ['quiet-'];
        yield 'double hyphen' => ['quiet--player'];
        yield 'text before' => ['é-quiet'];
        yield 'line after' => ["quiet\n"];
        yield 'too long' => [str_repeat('a', Guard::MAX_SLUG_BYTES + 1)];
    }

    #[DataProvider('badSlugs')]
    public function testATipRefusesAnIdentifierThatIsNotASlug(string $id): void
    {
        $this->expectExceptionObject(InvalidTip::because('The identifier of a tip is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.'));

        new Tip($id, 'Tip', 'Advice.', ['tag']);
    }

    #[DataProvider('badSlugs')]
    public function testATipRefusesATagThatIsNotASlug(string $tag): void
    {
        $this->expectExceptionObject(InvalidTip::because('A tag is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.'));

        new Tip('tip', 'Tip', 'Advice.', ['quiet-player', $tag]);
    }

    public function testATipAnswersAtLeastOneSituation(): void
    {
        $this->expectExceptionObject(InvalidTip::because('The tip "lonely" has no tag: it would answer no situation.'));

        new Tip('lonely', 'Lonely', 'Advice.', []);
    }

    public function testASituationKeepsItsMomentAndEachTagOnce(): void
    {
        $situation = Situation::at(Moment::Play, 'dragging-fight', 'low-energy', 'dragging-fight');

        self::assertSame(Moment::Play, $situation->moment);
        self::assertSame(['dragging-fight', 'low-energy'], $situation->tags);
        self::assertSame(['a'], new Situation(Moment::Opening, [5 => 'a'])->tags);
    }

    public function testASituationTakesUpToSixteenTags(): void
    {
        $tags = array_map(static fn (int $i): string => 'tag-'.$i, range(1, Situation::MAX_TAGS));

        self::assertSame($tags, new Situation(Moment::Play, $tags)->tags);

        $this->expectExceptionObject(InvalidTip::because('A situation has 1 to 16 tags, not 17.'));

        new Situation(Moment::Play, [...$tags, 'tag-17']);
    }

    public function testASituationHasAtLeastOneTag(): void
    {
        $this->expectExceptionObject(InvalidTip::because('A situation has 1 to 16 tags, not 0.'));

        new Situation(Moment::Play, []);
    }

    public function testASituationRefusesATagThatIsNotASlug(): void
    {
        $this->expectException(GmTipsExceptionInterface::class);

        Situation::at(Moment::Play, 'Quiet Player');
    }

    public function testTheBuiltInTagsAreDistinctSlugs(): void
    {
        $tags = Tag::all();

        self::assertCount(13, $tags);
        self::assertSame($tags, array_values(array_unique($tags)));
        self::assertSame($tags, Guard::slugs($tags, 'A tag'));
        self::assertSame(Tag::QUIET_PLAYER, $tags[0]);
        self::assertSame(Tag::WRAP_UP, $tags[12]);
    }
}
