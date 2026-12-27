<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Domain\Model\CandidateRecord;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Domain\Model\RegistrationRecord;
use Tilttek\GameNightBundle\Domain\Model\TableRecord;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\DbalNightStore;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Rows;

/**
 * What the store of the bundle does beyond that of the library: the lists and the removal, on each database.
 */
abstract class NightCatalogTestCase extends NightStoreTestCase
{
    abstract protected function connection(): Connection;

    #[Override]
    protected function store(): DbalNightStore
    {
        return new DbalNightStore($this->connection());
    }

    public function testEachQueryFindsItsNights(): void
    {
        $store = $this->store();
        $this->fill($store);

        foreach ([
            'to come' => [NightQuery::upcoming(new DateTimeImmutable('2027-03-20 20:00 America/Toronto')), ['b', 'c', 'd']],
            'to come, once one ended' => [NightQuery::upcoming(new DateTimeImmutable('2027-03-22 22:00 UTC')), ['d']],
            'signed up' => [NightQuery::signedUp('bob'), ['d', 'a']],
            'hosted' => [NightQuery::hostedBy('ivy'), ['e', 'd']],
            'all' => [NightQuery::all(), ['e', 'd', 'b', 'c', 'f', 'a']],
            'naming' => [NightQuery::naming('ivy'), ['e', 'd', 'c', 'f']],
            'naming another case' => [NightQuery::naming('Ivy'), []],
        ] as $what => [$query, $ids]) {
            self::assertSame([$ids, \count($ids)], [$this->ids($store, $query), $store->count($query)], $what);
        }
    }

    public function testAPageIsAPartOfTheList(): void
    {
        $store = $this->store();
        $this->fill($store);

        self::assertSame([['e'], ['d', 'b'], ['a'], []], [
            $this->ids($store, NightQuery::all(), 0, 1),
            $this->ids($store, NightQuery::all(), 1, 2),
            $this->ids($store, NightQuery::all(), 5, 2),
            $this->ids($store, NightQuery::all(), 6, 2),
        ]);
        self::assertSame(self::values($store->night('d')), self::values($store->page(NightQuery::hostedBy('ivy'), 1, 1)[0]));
    }

    public function testAPageStartsAtTheFirstNightAndHoldsOne(): void
    {
        $store = $this->store();

        foreach ([[-1, 1], [0, 0]] as [$offset, $limit]) {
            try {
                $store->page(NightQuery::all(), $offset, $limit);
                self::fail('No such page.');
            } catch (InvalidNight $refused) {
                self::assertSame('A store reads at least one night at once, from the first.', $refused->getMessage());
            }
        }
    }

    public function testARemovedNightLeavesNoRowAndItsIdentifierFree(): void
    {
        $store = $this->store();
        $first = $store->save(self::full());
        $other = $store->save(self::full('other'));
        $night = $store->save($first);

        self::assertConflict(static function () use ($store, $first): void {
            $store->delete($first);
        });
        self::assertSame(self::values($night), self::values($store->night('one')));

        $store->delete($night);
        self::assertConflict(static function () use ($store, $night): void {
            $store->delete($night);
        });
        self::assertSame(['other'], $this->ids($store, NightQuery::all()));
        self::assertSame([1, 2, 3, 2], array_map(fn (string $table): int => Rows::integer($this->connection()->fetchOne('SELECT COUNT(*) FROM '.$table)), [NightRecord::TABLE, TableRecord::TABLE, RegistrationRecord::TABLE, CandidateRecord::TABLE]));
        self::assertSame(self::values($other), self::values($store->night('other')));
        self::assertSame([], $store->save(self::night())->registrations);
    }

    protected function fill(DbalNightStore $store): void
    {
        $store->save(self::night('a', '2027-03-10 19:00 UTC', registrations: ['ada', 'bob']));
        $store->save(self::night('c', '2027-03-22 19:00 UTC', leader: 'ivy'));
        $store->save(self::night('b', '2027-03-22 19:00 UTC', registrations: ['ada']));
        $store->save(self::night('d', '2027-03-23 19:00 UTC', 'ivy', registrations: ['ivy', 'bob']));
        $store->save(self::night('e', '2027-03-24 19:00 UTC', 'ivy', NightStatus::Draft));
        $store->save(self::night('f', '2027-03-21 19:00 UTC', status: NightStatus::Cancelled, registrations: ['ivy']));
    }

    /**
     * @return list<string>
     */
    protected function ids(DbalNightStore $store, NightQuery $query, int $offset = 0, int $limit = 10): array
    {
        return array_map(static fn (GameNight $night): string => $night->id, $store->page($query, $offset, $limit));
    }
}
