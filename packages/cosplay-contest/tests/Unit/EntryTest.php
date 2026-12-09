<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Text;

#[CoversClass(Entry::class)]
#[CoversClass(Text::class)]
final class EntryTest extends TestCase
{
    public function testAnEntryStartsWithOneMinuteNoMusicAndNoPhoto(): void
    {
        $entry = Entry::of('e-17', 'beginner', ['u-201'], 'Aloy', 'Horizon Zero Dawn');

        self::assertSame('e-17', $entry->id);
        self::assertSame('beginner', $entry->division);
        self::assertSame(['u-201'], $entry->contestants);
        self::assertSame('Aloy', $entry->character);
        self::assertSame('Horizon Zero Dawn', $entry->source);
        self::assertSame(60, $entry->stageSeconds);
        self::assertNull($entry->music);
        self::assertSame(PhotoConsent::None, $entry->photos);
        self::assertFalse($entry->minor);
        self::assertFalse($entry->guardianConsent);
        self::assertFalse($entry->photosShown());
        self::assertFalse($entry->photosPublished());
    }

    public function testEachWithGivesANewEntryAndKeepsTheRest(): void
    {
        $entry = Entry::of('e-17', 'beginner', ['u-201', 'u-202'], 'Aloy', 'Horizon Zero Dawn');
        $changed = $entry->withStageSeconds(90)->withMusic('upload-88')->withPhotos(PhotoConsent::Public)->withMinor(true);

        self::assertSame(60, $entry->stageSeconds);
        self::assertSame(90, $changed->stageSeconds);
        self::assertSame('upload-88', $changed->music);
        self::assertSame(PhotoConsent::Public, $changed->photos);
        self::assertTrue($changed->minor);
        self::assertTrue($changed->guardianConsent);
        self::assertSame(['u-201', 'u-202'], $changed->contestants);
        self::assertSame('Aloy', $changed->character);
        self::assertSame('Horizon Zero Dawn', $changed->source);
        self::assertSame('beginner', $changed->division);
        self::assertSame('e-17', $changed->id);

        $again = $changed->withMinor(false)->withPhotos(PhotoConsent::Contest)->withMusic(null)->withStageSeconds(1);

        self::assertTrue($again->minor);
        self::assertFalse($again->guardianConsent);
        self::assertSame(PhotoConsent::Contest, $again->photos);
        self::assertNull($again->music);
        self::assertSame(1, $again->stageSeconds);
        self::assertSame(900, $again->withStageSeconds(900)->stageSeconds);

        $kept = $changed->withPhotos(PhotoConsent::None)->withMusic('upload-89')->withStageSeconds(30);

        self::assertTrue($kept->minor);
        self::assertTrue($kept->guardianConsent);
        self::assertSame('upload-89', $kept->music);
        self::assertSame(30, $kept->stageSeconds);
        self::assertSame(PhotoConsent::None, $kept->photos);
        self::assertSame(PhotoConsent::Public, $changed->withStageSeconds(30)->withMusic('x')->photos);
        self::assertSame('upload-88', $changed->withStageSeconds(30)->withPhotos(PhotoConsent::None)->withMinor(false)->music);
        self::assertSame(90, $changed->withMusic('x')->withPhotos(PhotoConsent::None)->withMinor(false)->stageSeconds);
    }

    /**
     * @return iterable<string, array{PhotoConsent, bool, bool, bool, bool}>
     */
    public static function photos(): iterable
    {
        yield 'none' => [PhotoConsent::None, false, false, false, false];
        yield 'contest' => [PhotoConsent::Contest, false, false, true, false];
        yield 'public' => [PhotoConsent::Public, false, false, true, true];
        yield 'none, a minor with consent' => [PhotoConsent::None, true, true, false, false];
        yield 'contest, a minor without consent' => [PhotoConsent::Contest, true, false, false, false];
        yield 'contest, a minor with consent' => [PhotoConsent::Contest, true, true, true, false];
        yield 'public, a minor without consent' => [PhotoConsent::Public, true, false, false, false];
        yield 'public, a minor with consent' => [PhotoConsent::Public, true, true, true, true];
    }

    #[DataProvider('photos')]
    public function testAMinorsPhotosNeedAGuardiansConsent(PhotoConsent $consent, bool $minor, bool $guardian, bool $shown, bool $published): void
    {
        $entry = Entry::of('e', 'd', ['u'], 'C', 'S')->withPhotos($consent);
        $entry = $minor ? $entry->withMinor($guardian) : $entry;

        self::assertSame($shown, $entry->photosShown());
        self::assertSame($published, $entry->photosPublished());
    }

    public function testAnEntryKnowsItsContestants(): void
    {
        $entry = Entry::of('e', 'd', ['u1', 'u2'], 'C', 'S');

        self::assertTrue($entry->hasContestant('u2'));
        self::assertFalse($entry->hasContestant('u3'));
    }

    public function testAnEntryIsRestoredAsStored(): void
    {
        $entry = Entry::restore('e', 'd', ['u1'], 'C', 'S', 75, 'm', PhotoConsent::Public, true, false);

        self::assertSame(75, $entry->stageSeconds);
        self::assertSame('m', $entry->music);
        self::assertSame(PhotoConsent::Public, $entry->photos);
        self::assertTrue($entry->minor);
        self::assertFalse($entry->guardianConsent);
        self::assertFalse(Entry::restore('e', 'd', ['u1'], 'C', 'S', 75, null, PhotoConsent::None, false, true)->minor);
        self::assertFalse(Entry::restore('e', 'd', ['u1'], 'C', 'S', 75, null, PhotoConsent::None, false, true)->guardianConsent);
    }

    public function testTheBoundsOfAnEntryAreTakenAtTheirLastAllowedValue(): void
    {
        $people = array_map(static fn (int $i): string => 'u'.$i, range(1, 20));
        $entry = Entry::of('e', 'd', $people, str_repeat('é', 200), str_repeat('é', 200))->withMusic(str_repeat('é', 200));

        self::assertCount(20, $entry->contestants);
        self::assertSame(200, mb_strlen($entry->character));
        self::assertSame(200, mb_strlen((string) $entry->music));
    }

    /**
     * @return iterable<string, array{string, string, list<string>, string, string, string}>
     */
    public static function refusedEntries(): iterable
    {
        yield 'an identifier with a space' => ['e 1', 'd', ['u'], 'C', 'S', 'An entry identifier'];
        yield 'a division with a space' => ['e', 'd d', ['u'], 'C', 'S', 'A division identifier'];
        yield 'no contestant' => ['e', 'd', [], 'C', 'S', 'Entry "e" has 1 to 20 contestants.'];
        yield '21 contestants' => ['e', 'd', array_map(static fn (int $i): string => 'u'.$i, range(1, 21)), 'C', 'S', 'Entry "e" has 1 to 20 contestants.'];
        yield 'a contestant with a space' => ['e', 'd', ['u 1'], 'C', 'S', 'A contestant identifier'];
        yield 'a contestant twice' => ['e', 'd', ['u1', 'u2', 'u1'], 'C', 'S', 'Entry "e" names the contestant "u1" twice.'];
        yield 'a blank character' => ['e', 'd', ['u'], ' ', 'S', 'The character of an entry is one line of 1 to 200 characters, not blank.'];
        yield 'a character of 201 characters' => ['e', 'd', ['u'], str_repeat('c', 201), 'S', 'The character of an entry'];
        yield 'a blank source' => ['e', 'd', ['u'], 'C', '', 'The work an entry comes from is one line of 1 to 200 characters, not blank.'];
        yield 'a source of 201 characters' => ['e', 'd', ['u'], 'C', str_repeat('s', 201), 'The work an entry comes from'];
    }

    /**
     * @param list<string> $contestants
     */
    #[DataProvider('refusedEntries')]
    public function testAnEntryOutOfItsShapeIsRefused(string $id, string $division, array $contestants, string $character, string $source, string $message): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains($message);

        Entry::of($id, $division, $contestants, $character, $source);
    }

    public function testAStageTimeOfNoSecondIsRefused(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('Entry "e" asks 1 to 900 seconds on stage.');

        Entry::of('e', 'd', ['u'], 'C', 'S')->withStageSeconds(0);
    }

    public function testAStageTimeOver900SecondsIsRefused(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('Entry "e" asks 1 to 900 seconds on stage.');

        Entry::of('e', 'd', ['u'], 'C', 'S')->withStageSeconds(901);
    }

    public function testMusicOn201CharactersIsRefused(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('The music of an entry is one line of 1 to 200 characters, not blank.');

        Entry::of('e', 'd', ['u'], 'C', 'S')->withMusic(str_repeat('m', 201));
    }
}
