<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

/**
 * The stored forms of the registrations of a contest and of its running order, in plain values a JSON column or a
 * file keeps. The registrations keep their contest, so that they read back on their own; instants are written in UTC
 * as `DATE_ATOM`. Reading checks every key and every value, and says where a refused value lies.
 *
 * ```
 * ['version' => 1, 'contest' => [
 *     'id' => 'spring-masquerade', 'name' => 'Spring masquerade',
 *     'divisions' => [['id' => 'beginner', 'label' => 'Beginner', 'capacity' => 20, 'stageSeconds' => 120]],
 *     'opens' => '2027-03-01T14:00:00+00:00', 'closes' => '2027-05-01T04:00:00+00:00',
 *     'entriesPerPerson' => 1, 'changeoverSeconds' => 30,
 * ], 'entries' => [[
 *     'id' => 'e-17', 'division' => 'beginner', 'contestants' => ['u-201'], 'character' => 'Aloy',
 *     'source' => 'Horizon Zero Dawn', 'stageSeconds' => 60, 'music' => 'upload-88', 'photos' => 'public',
 *     'minor' => false, 'guardianConsent' => false, 'status' => 'registered',
 * ]]]
 *
 * ['version' => 1, 'entries' => ['e-17', 'e-4'], 'breakSeconds' => 300]
 * ```
 */
final readonly class ContestCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'contest', 'entries'];

    private const array CONTEST_KEYS = ['id', 'name', 'divisions', 'opens', 'closes', 'entriesPerPerson', 'changeoverSeconds'];

    private const array DIVISION_KEYS = ['id', 'label', 'capacity', 'stageSeconds'];

    private const array ENTRY_KEYS = ['id', 'division', 'contestants', 'character', 'source', 'stageSeconds', 'music', 'photos', 'minor', 'guardianConsent', 'status'];

    private const array ORDER_KEYS = ['version', 'entries', 'breakSeconds'];

    /**
     * @return array{version: int, contest: array<string, mixed>, entries: list<array<string, mixed>>}
     */
    public function toArray(Registrations $registrations): array
    {
        $contest = $registrations->contest;

        return [
            'version' => self::VERSION,
            'contest' => [
                'id' => $contest->id,
                'name' => $contest->name,
                'divisions' => array_map(static fn (Division $division): array => [
                    'id' => $division->id,
                    'label' => $division->label,
                    'capacity' => $division->capacity,
                    'stageSeconds' => $division->maxStageSeconds,
                ], $contest->divisions),
                'opens' => $contest->opens->format(\DATE_ATOM),
                'closes' => $contest->closes->format(\DATE_ATOM),
                'entriesPerPerson' => $contest->entriesPerPerson,
                'changeoverSeconds' => $contest->changeoverSeconds,
            ],
            'entries' => array_map(static fn (Entry $entry): array => [
                'id' => $entry->id,
                'division' => $entry->division,
                'contestants' => $entry->contestants,
                'character' => $entry->character,
                'source' => $entry->source,
                'stageSeconds' => $entry->stageSeconds,
                'music' => $entry->music,
                'photos' => $entry->photos->value,
                'minor' => $entry->minor,
                'guardianConsent' => $entry->guardianConsent,
                'status' => $registrations->statusOf($entry->id)->value,
            ], $registrations->all()),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidCosplayContest when the form is not one this version writes, or holds a value the library refuses
     */
    public function fromArray(array $data): Registrations
    {
        $data = Stored::map($data, self::KEYS, 'registrations');
        $this->version($data['version']);
        $contest = $this->contest($data['contest']);
        $entries = [];

        foreach (Stored::list($data['entries'], 'entries') as $index => $value) {
            $place = \sprintf('entries[%d]', $index);
            $entries[] = Stored::wrapped($place, fn (): array => $this->entry($value, $place));
        }

        return Registrations::restore($contest, $entries);
    }

    /**
     * @return array{version: int, entries: list<string>, breakSeconds: int}
     */
    public function orderToArray(RunningOrder $order): array
    {
        return ['version' => self::VERSION, 'entries' => $order->ids(), 'breakSeconds' => $order->breakSeconds];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidCosplayContest when the form is not one this version writes, or names an entry the registrations
     *                               do not hold registered
     */
    public function orderFromArray(array $data, Registrations $registrations): RunningOrder
    {
        $data = Stored::map($data, self::ORDER_KEYS, 'order');
        $this->version($data['version']);
        $ids = Stored::strings($data['entries'], 'entries');
        $breakSeconds = Stored::int($data['breakSeconds'], 'breakSeconds');

        return RunningOrder::of($registrations, $ids, $breakSeconds);
    }

    /**
     * @throws InvalidCosplayContest
     */
    private function version(mixed $version): void
    {
        if (self::VERSION !== $version) {
            throw InvalidCosplayContest::at('version', \sprintf('%d, the version this library writes.', self::VERSION));
        }
    }

    /**
     * @throws InvalidCosplayContest
     */
    private function contest(mixed $value): Contest
    {
        $data = Stored::map($value, self::CONTEST_KEYS, 'contest');
        $divisions = [];

        foreach (Stored::list($data['divisions'], 'contest.divisions') as $index => $item) {
            $place = \sprintf('contest.divisions[%d]', $index);
            $division = Stored::map($item, self::DIVISION_KEYS, $place);
            $id = Stored::string($division['id'], $place.'.id');
            $label = Stored::string($division['label'], $place.'.label');
            $capacity = Stored::nullableInt($division['capacity'], $place.'.capacity');
            $seconds = Stored::int($division['stageSeconds'], $place.'.stageSeconds');
            $divisions[] = Stored::wrapped($place, static fn (): Division => new Division($id, $label, $capacity, $seconds));
        }

        $id = Stored::string($data['id'], 'contest.id');
        $name = Stored::string($data['name'], 'contest.name');
        $opens = $this->instant($data['opens'], 'contest.opens');
        $closes = $this->instant($data['closes'], 'contest.closes');
        $perPerson = Stored::int($data['entriesPerPerson'], 'contest.entriesPerPerson');
        $changeover = Stored::int($data['changeoverSeconds'], 'contest.changeoverSeconds');

        return Stored::wrapped('contest', static fn (): Contest => new Contest($id, $name, $divisions, $opens, $closes, $perPerson, $changeover));
    }

    /**
     * @return array{Entry, Status}
     *
     * @throws InvalidCosplayContest
     */
    private function entry(mixed $value, string $place): array
    {
        $data = Stored::map($value, self::ENTRY_KEYS, $place);
        $photos = PhotoConsent::tryFrom(Stored::string($data['photos'], $place.'.photos')) ?? throw InvalidCosplayContest::at($place.'.photos', 'one of none, contest, public.');
        $status = Status::tryFrom(Stored::string($data['status'], $place.'.status')) ?? throw InvalidCosplayContest::at($place.'.status', 'one of registered, waitlisted.');

        $entry = Entry::restore(
            Stored::string($data['id'], $place.'.id'),
            Stored::string($data['division'], $place.'.division'),
            Stored::strings($data['contestants'], $place.'.contestants'),
            Stored::string($data['character'], $place.'.character'),
            Stored::string($data['source'], $place.'.source'),
            Stored::int($data['stageSeconds'], $place.'.stageSeconds'),
            Stored::nullableString($data['music'], $place.'.music'),
            $photos,
            Stored::bool($data['minor'], $place.'.minor'),
            Stored::bool($data['guardianConsent'], $place.'.guardianConsent'),
        );

        return [$entry, $status];
    }

    /**
     * @throws InvalidCosplayContest
     */
    private function instant(mixed $value, string $place): DateTimeImmutable
    {
        $text = Stored::string($value, $place);
        $instant = DateTimeImmutable::createFromFormat(\DATE_ATOM, $text, new DateTimeZone('UTC'));

        if (false === $instant || $instant->format(\DATE_ATOM) !== $text) {
            throw InvalidCosplayContest::at($place, 'an instant written as 2027-05-01T09:00:00+00:00.');
        }

        return $instant;
    }
}
