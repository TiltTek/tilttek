<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\ContestCodec;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContest\Stored;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;

#[CoversClass(ContestCodec::class)]
#[CoversClass(Stored::class)]
final class ContestCodecTest extends TestCase
{
    public function testRegistrationsAreWrittenInPlainValues(): void
    {
        $registrations = Masquerade::registrations()
            ->register(Masquerade::entry('b3', 'beginner', 'u20')->withMusic('upload-88')->withPhotos(PhotoConsent::Public)->withMinor(true), Masquerade::open());
        $data = new ContestCodec()->toArray($registrations);

        self::assertSame(1, $data['version']);
        self::assertSame([
            'id' => 'spring',
            'name' => 'Spring masquerade',
            'divisions' => [
                ['id' => 'beginner', 'label' => 'Beginner', 'capacity' => 2, 'stageSeconds' => 120],
                ['id' => 'master', 'label' => 'Master', 'capacity' => null, 'stageSeconds' => 180],
                ['id' => 'group', 'label' => 'Group', 'capacity' => null, 'stageSeconds' => 240],
            ],
            'opens' => '2027-03-01T14:00:00+00:00',
            'closes' => '2027-05-01T04:00:00+00:00',
            'entriesPerPerson' => 1,
            'changeoverSeconds' => 30,
        ], $data['contest']);
        self::assertSame([
            'id' => 'b3',
            'division' => 'beginner',
            'contestants' => ['u20'],
            'character' => 'Character b3',
            'source' => 'Work b3',
            'stageSeconds' => 60,
            'music' => 'upload-88',
            'photos' => 'public',
            'minor' => true,
            'guardianConsent' => true,
            'status' => 'waitlisted',
        ], $data['entries'][5]);
        self::assertSame('registered', $data['entries'][0]['status']);
        self::assertCount(6, $data['entries']);
    }

    public function testRegistrationsReadBackToTheSameForm(): void
    {
        $codec = new ContestCodec();
        $registrations = Masquerade::registrations()->register(Masquerade::entry('b3', 'beginner', 'u20'), Masquerade::open());
        $data = $codec->toArray($registrations);
        $read = $codec->fromArray($data);

        self::assertSame($data, $codec->toArray($read));
        self::assertSame(Status::Waitlisted, $read->statusOf('b3'));
        self::assertSame('2027-03-01T14:00:00+00:00', $read->contest->opens->format(\DATE_ATOM));
        self::assertSame('UTC', $read->contest->opens->getTimezone()->getName());

        $data['contest']['closes'] = '2027-05-01T00:00:00-04:00';

        self::assertSame('2027-05-01T04:00:00+00:00', $codec->fromArray($data)->contest->closes->format(\DATE_ATOM));
    }

    public function testARunningOrderReadsBackToTheSameForm(): void
    {
        $codec = new ContestCodec();
        $registrations = Masquerade::registrations();
        $order = RunningOrder::draw($registrations, 'spring-2027', breakSeconds: 300)->moveTo('b1', 1);
        $data = $codec->orderToArray($order);

        self::assertSame(['version' => 1, 'entries' => ['b1', 'b2', 'm2', 'm1', 'g1'], 'breakSeconds' => 300], $data);
        self::assertSame($data, $codec->orderToArray($codec->orderFromArray($data, $registrations)));
    }

    /**
     * @return iterable<string, array{Closure(array<mixed>): array<mixed>, non-empty-string}>
     */
    public static function refusedRegistrations(): iterable
    {
        yield 'a missing key' => [static fn (array $data): array => array_diff_key($data, ['entries' => true]), 'registrations: the keys are version, contest, entries; missing entries.'];
        yield 'an unknown key' => [static fn (array $data): array => $data + ['extra' => 1, 7 => 2], 'registrations: the keys are version, contest, entries; unknown extra, 7.'];
        yield 'another version' => [static fn (array $data): array => ['version' => 2] + $data, 'version: 1, the version this library writes.'];
        yield 'a version as text' => [static fn (array $data): array => ['version' => '1'] + $data, 'version: 1, the version'];
        yield 'a contest not a map' => [static fn (array $data): array => ['contest' => 'spring'] + $data, 'contest: a map.'];
        yield 'divisions not a list' => [static fn (array $data): array => self::contest($data, ['divisions' => ['a' => []]]), 'contest.divisions: a list.'];
        yield 'a division not a map' => [static fn (array $data): array => self::contest($data, ['divisions' => [1]]), 'contest.divisions[0]: a map.'];
        yield 'a division without label' => [static fn (array $data): array => self::contest($data, ['divisions' => [['id' => 'd', 'capacity' => null, 'stageSeconds' => 60]]]), 'contest.divisions[0]: the keys are id, label, capacity, stageSeconds; missing label.'];
        yield 'a division identifier as a number' => [static fn (array $data): array => self::contest($data, ['divisions' => [['id' => 1, 'label' => 'D', 'capacity' => null, 'stageSeconds' => 60]]]), 'contest.divisions[0].id: a text.'];
        yield 'a division label as a number' => [static fn (array $data): array => self::contest($data, ['divisions' => [['id' => 'd', 'label' => 1, 'capacity' => null, 'stageSeconds' => 60]]]), 'contest.divisions[0].label: a text.'];
        yield 'a capacity as text' => [static fn (array $data): array => self::contest($data, ['divisions' => [['id' => 'd', 'label' => 'D', 'capacity' => '2', 'stageSeconds' => 60]]]), 'contest.divisions[0].capacity: a whole number.'];
        yield 'division stage seconds as text' => [static fn (array $data): array => self::contest($data, ['divisions' => [['id' => 'd', 'label' => 'D', 'capacity' => 2, 'stageSeconds' => '60']]]), 'contest.divisions[0].stageSeconds: a whole number.'];
        yield 'a division out of its bounds' => [static fn (array $data): array => self::contest($data, ['divisions' => [['id' => 'd', 'label' => 'D', 'capacity' => 0, 'stageSeconds' => 60]]]), 'contest.divisions[0]: Division "d" takes 1 to 1000 entries, or has no limit.'];
        yield 'a contest identifier as a number' => [static fn (array $data): array => self::contest($data, ['id' => 1]), 'contest.id: a text.'];
        yield 'a contest name as a number' => [static fn (array $data): array => self::contest($data, ['name' => 1]), 'contest.name: a text.'];
        yield 'an opening as a number' => [static fn (array $data): array => self::contest($data, ['opens' => 1]), 'contest.opens: a text.'];
        yield 'an opening without offset' => [static fn (array $data): array => self::contest($data, ['opens' => '2027-03-01T14:00:00']), 'contest.opens: an instant written as 2027-05-01T09:00:00+00:00.'];
        yield 'an opening on a day that is not' => [static fn (array $data): array => self::contest($data, ['opens' => '2027-02-30T14:00:00+00:00']), 'contest.opens: an instant written as'];
        yield 'entries a person as text' => [static fn (array $data): array => self::contest($data, ['entriesPerPerson' => '1']), 'contest.entriesPerPerson: a whole number.'];
        yield 'a changeover as text' => [static fn (array $data): array => self::contest($data, ['changeoverSeconds' => '30']), 'contest.changeoverSeconds: a whole number.'];
        yield 'a contest out of its bounds' => [static fn (array $data): array => self::contest($data, ['changeoverSeconds' => 601]), 'contest: The stage of contest "spring" changes between two entries in 0 to 600 seconds.'];
        yield 'a contest closing when it opens' => [static fn (array $data): array => self::contest($data, ['closes' => '2027-03-01T14:00:00+00:00']), 'contest: The registrations of contest "spring" close after they open.'];
        yield 'entries not a list' => [static fn (array $data): array => ['entries' => ['a' => 1]] + $data, 'entries: a list.'];
        yield 'an entry not a map' => [static fn (array $data): array => self::entry($data, null), 'entries[0]: a map.'];
        yield 'an entry with an unknown key' => [static fn (array $data): array => self::entry($data, ['extra' => true]), 'entries[0]: the keys are id, division, contestants, character, source, stageSeconds, music, photos, minor, guardianConsent, status; unknown extra.'];
        yield 'an entry identifier as a number' => [static fn (array $data): array => self::entry($data, ['id' => 1]), 'entries[0].id: a text.'];
        yield 'a division as a number' => [static fn (array $data): array => self::entry($data, ['division' => 1]), 'entries[0].division: a text.'];
        yield 'contestants not a list' => [static fn (array $data): array => self::entry($data, ['contestants' => 'u1']), 'entries[0].contestants: a list.'];
        yield 'a contestant as a number' => [static fn (array $data): array => self::entry($data, ['contestants' => ['u1', 2]]), 'entries[0].contestants[1]: a text.'];
        yield 'a character as a number' => [static fn (array $data): array => self::entry($data, ['character' => 1]), 'entries[0].character: a text.'];
        yield 'a source as a number' => [static fn (array $data): array => self::entry($data, ['source' => 1]), 'entries[0].source: a text.'];
        yield 'stage seconds as text' => [static fn (array $data): array => self::entry($data, ['stageSeconds' => '60']), 'entries[0].stageSeconds: a whole number.'];
        yield 'music as a number' => [static fn (array $data): array => self::entry($data, ['music' => 1]), 'entries[0].music: a text.'];
        yield 'photos as a number' => [static fn (array $data): array => self::entry($data, ['photos' => 1]), 'entries[0].photos: a text.'];
        yield 'unknown photos' => [static fn (array $data): array => self::entry($data, ['photos' => 'all']), 'entries[0].photos: one of none, contest, public.'];
        yield 'minor as a number' => [static fn (array $data): array => self::entry($data, ['minor' => 0]), 'entries[0].minor: true or false.'];
        yield 'guardian consent as a number' => [static fn (array $data): array => self::entry($data, ['guardianConsent' => 1]), 'entries[0].guardianConsent: true or false.'];
        yield 'status as a number' => [static fn (array $data): array => self::entry($data, ['status' => 1]), 'entries[0].status: a text.'];
        yield 'an unknown status' => [static fn (array $data): array => self::entry($data, ['status' => 'withdrawn']), 'entries[0].status: one of registered, waitlisted.'];
        yield 'an entry out of its bounds' => [static fn (array $data): array => self::entry($data, ['stageSeconds' => 0]), 'entries[0]: Entry "b1" asks 1 to 900 seconds on stage.'];
        yield 'an entry naming a place already' => [static fn (array $data): array => self::entry($data, ['character' => '']), 'entries[0]: The character of an entry is one line of 1 to 200 characters, not blank.'];
        yield 'an entry of an unknown division' => [static fn (array $data): array => self::entry($data, ['division' => 'elders']), 'entries[0]: Contest "spring" holds no division "elders".'];
    }

    /**
     * @param Closure(array<mixed>): array<mixed> $change
     * @param non-empty-string                    $message
     */
    #[DataProvider('refusedRegistrations')]
    public function testAFormOutOfItsShapeIsRefusedWithItsPlace(Closure $change, string $message): void
    {
        $data = new ContestCodec()->toArray(Masquerade::registrations());

        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains($message);

        try {
            new ContestCodec()->fromArray($change($data));
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            self::assertStringStartsWith($message, $invalidCosplayContest->getMessage());

            throw $invalidCosplayContest;
        }
    }

    public function testAnUnknownKeyIsShownCut(): void
    {
        $data = new ContestCodec()->toArray(Masquerade::registrations());
        $data[str_repeat('k', 100)] = 1;

        $this->expectExceptionMessageIsOrContains('registrations: the keys are version, contest, entries; unknown '.str_repeat('k', 79).'….');

        new ContestCodec()->fromArray($data);
    }

    public function testARefusalAlreadyNamingItsPlaceIsKept(): void
    {
        $this->expectExceptionMessageIsOrContains('entries[0]: x');

        Stored::wrapped('entries[0]', static fn (): never => throw InvalidCosplayContest::at('entries[0]', 'x'));
    }

    public function testAStoredOrderOutOfItsShapeIsRefused(): void
    {
        $codec = new ContestCodec();
        $registrations = Masquerade::registrations();
        $cases = [
            [['version' => 1, 'entries' => []], 'order: the keys are version, entries, breakSeconds; missing breakSeconds.'],
            [['version' => 0, 'entries' => [], 'breakSeconds' => 0], 'version: 1, the version this library writes.'],
            [['version' => 1, 'entries' => 'b1', 'breakSeconds' => 0], 'entries: a list.'],
            [['version' => 1, 'entries' => [1], 'breakSeconds' => 0], 'entries[0]: a text.'],
            [['version' => 1, 'entries' => [], 'breakSeconds' => '0'], 'breakSeconds: a whole number.'],
            [['version' => 1, 'entries' => ['zz'], 'breakSeconds' => 0], 'Contest "spring" has no registered entry "zz" to put on stage.'],
        ];

        foreach ($cases as [$data, $message]) {
            try {
                $codec->orderFromArray($data, $registrations);
                self::fail('A wrong order was read.');
            } catch (InvalidCosplayContest $invalidCosplayContest) {
                self::assertSame($message, $invalidCosplayContest->getMessage());
            }
        }
    }

    /**
     * @param array<mixed>         $data
     * @param array<string, mixed> $changes
     *
     * @return array<mixed>
     */
    private static function contest(array $data, array $changes): array
    {
        self::assertIsArray($data['contest']);
        $data['contest'] = $changes + $data['contest'];

        return $data;
    }

    /**
     * @param array<mixed>              $data
     * @param array<string, mixed>|null $changes
     *
     * @return array<mixed>
     */
    private static function entry(array $data, ?array $changes): array
    {
        self::assertIsArray($data['entries']);
        self::assertIsArray($data['entries'][0]);
        $data['entries'][0] = null === $changes ? 1 : $changes + $data['entries'][0];

        return $data;
    }
}
