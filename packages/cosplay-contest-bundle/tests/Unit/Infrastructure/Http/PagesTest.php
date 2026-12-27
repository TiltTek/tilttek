<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;
use Tilttek\CosplayContestBundle\Application\NoContestAccess;
use Tilttek\CosplayContestBundle\Application\NoContestantDirectory;
use Tilttek\CosplayContestBundle\Infrastructure\Http\EntryExport;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Paging;
use Tilttek\CosplayContestBundle\Infrastructure\Http\People;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Members;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(EntryExport::class)]
#[CoversClass(NoContestAccess::class)]
#[CoversClass(NoContestantDirectory::class)]
#[CoversClass(Paging::class)]
#[CoversClass(People::class)]
final class PagesTest extends TestCase
{
    public function testAPageOutOfTheListIsTheNearestThereIs(): void
    {
        $page = static fn (string $asked, int $count = 51): Paging => Paging::of(new Request(['page' => $asked]), $count, 25);

        foreach (['' => 1, '1' => 1, '2' => 2, '3' => 3, '4' => 3, '1000000' => 3, '99999999999999999999999' => 3, '0' => 1, '-1' => 1, '2x' => 1, "2\n" => 1, 'x2' => 1] as $asked => $shown) {
            self::assertSame([$shown, 3, ($shown - 1) * 25], [$page((string) $asked)->page, $page((string) $asked)->pages, $page((string) $asked)->offset()], (string) $asked);
        }

        self::assertSame([1, 1, 2], [$page('5', 0)->page, $page('5', 25)->pages, $page('5', 26)->pages]);
        self::assertSame([51, 25], [$page('1')->count, $page('1')->size]);
        $this->expectException(BadRequestException::class);
        Paging::of(new Request(['page' => ['2']]), 51, 25);
    }

    public function testAMemberWithoutANameIsShownAsOne(): void
    {
        $members = new Members();
        unset($members->names['bob']);
        $site = new Site(Database::sqlite());
        $site->open();
        $site->enter('e-1', people: ['ada', 'bob', '42']);
        $site->jury->seat('gala', 'solo', 'jo', true);

        self::assertSame(['ada' => 'Ada <b>', 'bob' => 'people.unnamed', 42 => 'Forty-two', 'jo' => 'Jo'], $this->people($members)->of($site->show()));

        $directory = $this->createMock(ContestantDirectory::class);
        $directory->expects(self::once())->method('names')->with(['ada', 'bob'])->willReturn([]);
        self::assertCount(2, $this->people($directory)->names(['ada', 'ada', 'bob']));
        self::assertSame([], $this->people($directory)->names([]));
    }

    public function testTheFileOfTheEntries(): void
    {
        $site = new Site(Database::sqlite());
        $site->open(Site::contest(perPerson: 9));
        $site->registry->register('gala', Entry::restore('e-1', '42', ['ada', 'bob'], '=1+1', 'Say "hi", you', 75, null, PhotoConsent::Public, false, false), 'ada', new SplFileInfo(__FILE__));
        $site->registry->register('gala', Entry::restore('e-2', 'solo', ['ghost'], " \t@sum", '+1', 60, null, PhotoConsent::Public, true, false), 'ghost');
        $site->registry->register('gala', Entry::restore('e-3', 'solo', ['ghost'], '-1', 'a=b', 60, null, PhotoConsent::Contest, false, false), 'ghost');
        self::assertStringContainsString("75,1,1,1,\r\n", new EntryExport($this->people(new Members()))->csv($site->show()));
        $site->stage->draw('gala', 'seed', 0);
        $site->stage->move('gala', 'e-3', 1);
        $site->registry->register('gala', Entry::of('e-4', 'solo', ['dan'], 'Late', 'Work'), 'dan');

        self::assertSame(implode("\r\n", [
            'id,division,status,character,work,contestants,stage_seconds,music,photos_shown,photos_published,position',
            '"e-1","Group","registered","\'=1+1","Say ""hi"", you","Ada <b>; Bob",75,1,1,1,3',
            "\"e-2\",\"Solo\",\"registered\",\"' \t@sum\",\"'+1\",\"people.unnamed\",60,0,0,0,2",
            '"e-3","Solo","registered","\'-1","a=b","people.unnamed",60,0,1,0,1',
            '"e-4","Solo","waitlisted","Late","Work","Dan",60,0,0,0,',
            '',
        ]), new EntryExport($this->people(new Members()))->csv($site->show()));
    }

    public function testWithoutTheServicesOfTheApplicationEverybodyIsAVisitor(): void
    {
        $access = new NoContestAccess();
        $directory = new NoContestantDirectory();

        self::assertNull($access->member());
        self::assertFalse($access->organizes('ada', 'gala'));
        self::assertFalse($access->creates('ada'));
        self::assertSame([[], [], []], [$directory->names(['ada']), $directory->companions('ada'), $directory->judges('gala')]);
    }

    private function people(ContestantDirectory $directory): People
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new People($directory, $translator);
    }
}
