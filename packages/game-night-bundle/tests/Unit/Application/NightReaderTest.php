<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Application\NightQueryKind;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;

#[CoversClass(NightQuery::class)]
#[CoversClass(NightQueryKind::class)]
#[CoversClass(NightReader::class)]
final class NightReaderTest extends TestCase
{
    public function testADraftExistsForThoseWhoRunItOnly(): void
    {
        $site = new Site(Database::sqlite());
        $site->access->managers = ['max'];

        $night = $site->night();
        $site->nights->plan('draft', $night->startsAt, $night->endsAt, 'club', 'hal');

        foreach (['hal' => true, 'max' => true, 'ada' => false, 'Hal' => false] as $member => $runs) {
            self::assertSame('one', $site->reader->night('one', $member)->id);
            self::assertSame($runs, $site->reader->runs($night, $member));

            foreach ([
                static fn (): string => $site->reader->night('draft', $member)->id,
                static fn (): string => $site->reader->run('draft', $member)->id,
                static fn (): string => $site->reader->run('one', $member)->id,
            ] as $number => $read) {
                try {
                    self::assertSame([$runs, 2 === $number ? 'one' : 'draft'], [true, $read()]);
                } catch (NightNotFound $notFound) {
                    self::assertFalse($runs);
                    self::assertEquals(NightNotFound::withId(2 === $number ? 'one' : 'draft'), $notFound);
                }
            }
        }
    }

    public function testTheNamesAreForThoseWhoHoldAPlaceOrRunTheNight(): void
    {
        $site = new Site(Database::sqlite());
        $site->access->managers = ['max'];

        $night = $site->night(members: ['ada', 'bob', 'cleo']);

        self::assertSame([true, true, false, false, true, true], array_map(static fn (string $member): bool => $site->reader->meets($night, $member), ['ada', 'bob', 'cleo', 'zed', 'hal', 'max']));
    }

    public function testTheListsOfAMember(): void
    {
        $site = new Site(Database::sqlite());
        $site->access->managers = ['max'];
        $site->night();
        $site->night('two', at: '2027-03-21 19:00 UTC', host: 'ivy');
        $site->clock->modify('2027-03-20 22:00 UTC');

        self::assertEquals([NightQuery::hostedBy('hal'), NightQuery::all()], [$site->reader->runBy('hal'), $site->reader->runBy('max')]);
        self::assertSame([1, 2], [$site->reader->count($site->reader->upcoming()), $site->reader->count(NightQuery::all())]);
        self::assertSame(['one'], array_map(static fn (GameNight $night): string => $night->id, $site->reader->page(NightQuery::all(), 1, 1)));
    }

    public function testWhoHostsANight(): void
    {
        $site = new Site(Database::sqlite());
        $site->night(members: ['ada']);

        self::assertSame([true, false, false], array_map($site->reader->hosts(...), ['hal', 'ada', '42']));
    }

    public function testAQueryNamesAMemberByTheirIdentifier(): void
    {
        foreach ([NightQuery::signedUp(...), NightQuery::hostedBy(...), NightQuery::naming(...)] as $query) {
            self::assertSame('ada', $query('ada')->member);

            try {
                $query('ada@example.com');
                self::fail('An address is no identifier.');
            } catch (InvalidNight $refused) {
                self::assertNotSame('', $refused->getMessage());
            }
        }
    }
}
