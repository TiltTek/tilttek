<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelfBundle\Application\ShelfForgetter;

/**
 * Who opens what, and what an address or a form made by hand gives.
 */
#[CoversNothing]
final class AccessTest extends ScreensTestCase
{
    /**
     * The status, the headers but the date, and the words of the answer: what tells two answers apart.
     *
     * @return array{int, array<string, list<?string>>, string}
     */
    private function seen(string $path): array
    {
        $status = $this->answer($path);
        $headers = $this->client->getResponse()->headers->all();
        unset($headers['date'], $headers['x-debug-exception-file']);
        $body = $this->client->getResponse()->isSuccessful() ? $this->html() : (string) preg_replace('/<!--.*?-->|<body.*/s', '', $this->html());

        /** @var array<string, list<?string>> $headers */
        return [$status, $headers, $body];
    }

    /**
     * @return iterable<string, array{?string, Visibility, bool}>
     */
    public static function viewers(): iterable
    {
        foreach (['a visitor' => null, 'a member' => 'bob'] as $name => $viewer) {
            foreach (Visibility::cases() as $visibility) {
                yield $name.', '.$visibility->value => [$viewer, $visibility, Visibility::Public === $visibility || null !== $viewer && Visibility::Members === $visibility];
            }
        }
    }

    #[DataProvider('viewers')]
    public function testAShelfIsReadByThoseItsMemberChose(?string $viewer, Visibility $visibility, bool $shown): void
    {
        $this->place('ada', location: 'Attic');
        $this->shelves->wish('ada', new Wish('go'));
        $this->shelves->share('ada', $visibility, $visibility);
        $this->as($viewer);

        foreach (['/member/ada' => 'Azul', '/member/ada/wishes' => 'Go'] as $path => $title) {
            $answer = $this->seen($path);

            if ($shown) {
                self::assertSame(200, $answer[0]);
                self::assertStringContainsString($title, $this->main());
                self::assertResponseHeaderSame('X-Robots-Tag', 'noindex');
                self::assertResponseHeaderSame('Cache-Control', 'no-store, private');
                // Refused by the application, the page is that of a shelf that does not exist.
                $this->access()->closed = ['ada'];
                $answer = $this->seen($path);
                $this->access()->closed = [];
            }

            self::assertSame(null === $viewer ? 403 : 404, $answer[0]);
            self::assertSame($this->seen(str_replace('ada', 'zoe', $path)), $answer);
            self::assertStringNotContainsString('Ada', $answer[2]);
        }
    }

    public function testAShelfOfOneShownPartNamesNoOther(): void
    {
        $this->place('ada');
        $this->shelves->wish('ada', new Wish('go'));
        $this->shelves->share('ada', Visibility::Private, Visibility::Public);
        $this->as(null);

        self::assertSame(303, $this->answer('/member/ada'));
        self::assertResponseRedirects('/shelf/member/ada/wishes');
        self::assertStringNotContainsString('Azul', $this->open('/member/ada/wishes'));
        self::assertNotContains('/shelf/member/ada', $this->values('a', 'href'));

        $this->shelves->share('ada', Visibility::Public, Visibility::Private);
        self::assertStringNotContainsString('Go', $this->open('/member/ada'));
        self::assertNotContains('/shelf/member/ada/wishes', $this->values('a', 'href'));
        self::assertSame(403, $this->answer('/member/ada/wishes'));
    }

    public function testWhatStaysWithTheMemberIsNeverInThePageOfAnother(): void
    {
        $this->shelves->place('ada', new Copy('box-secret', 'azul', [CopyStatus::Owned], 'French', 'Attic', false, true));
        $this->catalog->add('late', $this->catalog->get('go')->details());
        $this->games()->titles['late'] = 'Hidden title';
        $this->shelves->place('ada', new Copy('box-2', 'late'));
        $this->shelves->wish('ada', new Wish('late'));
        $this->shelves->note('ada', new Note('azul', 8, 'Secret comment', ['secret tag'], 77));
        $this->shelves->share('ada', Visibility::Public, Visibility::Public);

        $this->catalog->hide('late');

        foreach ([null, 'bob'] as $viewer) {
            $this->as($viewer);
            $html = '';

            foreach (['/member/ada', '/member/ada/wishes'] as $path) {
                $this->open($path);
                $html .= $this->html();
            }

            self::assertStringContainsString('French', $html);
            self::assertStringContainsString('A game no longer listed', $html);

            foreach (['Attic', 'stays at home', 'box-secret', 'imported', 'Secret', 'secret tag', '77', 'Hidden title', 'late'] as $secret) {
                self::assertStringNotContainsString($secret, $html, $secret);
            }
        }

        $this->as('ada');
        self::assertStringContainsString('Hidden title', $this->open('/mine'));
    }

    /**
     * The application may give one name to a friend and none to another: it is told who reads.
     */
    public function testTheDirectoryIsToldWhoReads(): void
    {
        $this->shelves->share('ada', Visibility::Public, Visibility::Private);

        foreach (['bob', null, 'ada'] as $viewer) {
            $this->as($viewer);
            $this->open('/member/ada');
        }

        self::assertSame([['bob', ['ada']], [null, ['ada']], ['ada', ['ada']]], $this->members()->asked);

        $this->members()->names = [];
        self::assertStringContainsString('The games of A member', $this->open('/member/ada'));
        self::assertStringNotContainsString('>ada<', $this->html());
    }

    /**
     * Once the account is erased, its page is that of a shelf that never was.
     */
    public function testAnErasedAccountIsSeenNowhere(): void
    {
        $this->place('ada');
        $this->shelves->share('ada', Visibility::Public, Visibility::Public);
        $this->service(ShelfForgetter::class)->forget('ada');
        $this->as('bob');

        self::assertSame($this->seen('/member/zoe'), $this->seen('/member/ada'));
    }

    /**
     * An address names no member: a box of another one is none of the viewer's.
     */
    public function testAnAddressOnlyReachesOnesOwnShelf(): void
    {
        $this->place('ada', 'box-of-ada');
        $this->shelves->wish('ada', new Wish('go'));
        $this->shelves->note('ada', new Note('old', 8));

        $this->catalog->hide('old');
        $token = $this->token();
        $this->as('bob');

        foreach (['/copy/box-of-ada', '/copy/box-of-ada/remove', '/game/go/wish/remove', '/game/old/note', '/game/old/note/remove', '/game/old/copy', '/game/old/wish', '/game/lost/copy'] as $path) {
            self::assertSame(404, $this->answer($path), $path);
        }

        foreach (['/copy/box-of-ada/remove', '/game/go/wish/remove', '/game/go/wish/up', '/game/go/wish/down'] as $path) {
            self::assertSame(303, $this->answer($path, 'POST', ['_token' => $token]), $path);
            self::assertStringContainsString('refused=refused', (string) $this->client->getResponse()->headers->get('Location'), $path);
        }

        self::assertSame(303, $this->answer('/mine/remove', 'POST', ['_token' => $token, 'version' => $this->shelves->shelf('ada')->version]));
        self::assertSame(303, $this->answer('/game/old/note/remove', 'POST', ['_token' => $token]));
        $shelf = $this->shelves->shelf('ada');
        self::assertSame([1, 1, 1], [\count($shelf->copies()), \count($shelf->wishes()), \count($shelf->notes())]);

        // Its own member still reads and removes a note of a game the catalogue hides.
        $this->as('ada');
        self::assertStringContainsString('Old game', $this->open('/game/old/note'));
        self::assertStringContainsString('Old game', $this->open('/game/old/note/remove'));
    }

    public function testAFormWithoutItsTokenDoesNothing(): void
    {
        $this->as('ada');
        $this->place('ada');
        $this->shelves->wish('ada', new Wish('azul'));
        $this->shelves->wish('ada', new Wish('go'));
        $this->shelves->note('ada', new Note('azul', 8));

        $version = $this->shelves->shelf('ada')->version;

        foreach (['/mine/remove', '/copy/box/remove', '/game/azul/wish/remove', '/game/azul/wish/down', '/game/go/wish/up', '/game/azul/note/remove'] as $path) {
            foreach ([[], ['_token' => ''], ['_token' => 'wrong']] as $fields) {
                self::assertSame(403, $this->answer($path, 'POST', $fields), $path);
            }
        }

        foreach (['/game/azul/copy' => 'copy', '/copy/box' => 'copy', '/game/azul/wish' => 'wish', '/game/azul/note' => 'note', '/sharing' => 'sharing', '/import' => 'import'] as $path => $name) {
            foreach ([['_token' => 'wrong'], []] as $fields) {
                self::assertSame(422, $this->answer($path, 'POST', [$name => $fields + ['comment' => 'x']]), $path);
            }
        }

        self::assertSame($version, $this->shelves->shelf('ada')->version);
    }

    public function testNothingIsRemovedByAnAddress(): void
    {
        $this->as('ada');
        $this->place('ada');

        self::assertStringContainsString('Remove Azul', $this->open('/copy/box/remove'));
        $this->client->request('HEAD', '/shelf/copy/box/remove');
        self::assertResponseIsSuccessful();
        self::assertSame(405, $this->answer('/copy/box/remove', 'DELETE'));
        self::assertStringContainsString('Remove all my copies?', $this->open('/mine/remove'));
        // Without the version its page gives, the button never empties a shelf.
        $token = $this->values('input[name="_token"]', 'value')[0];
        self::assertSame(303, $this->answer('/mine/remove', 'POST', ['_token' => $token]));
        self::assertResponseRedirects('/shelf/mine?refused=stale');
        self::assertSame(400, $this->answer('/mine/remove', 'POST', ['_token' => $token, 'version' => 'x']));
        self::assertCount(1, $this->shelves->shelf('ada')->copies());
    }

    public function testAnAddressMadeByHandIsNoFailure(): void
    {
        $this->as('ada');
        $this->place('ada');

        foreach (['/games?q[]=a', '/mine?page[]=2', '/mine?status[]=owned', '/mine?refused[]=stale', '/copy/box/remove?page[]=2'] as $path) {
            self::assertSame(400, $this->answer($path), $path);
        }

        foreach (['/mine?page=0', '/mine?page=99999999999999999999', '/mine?status=everything'] as $path) {
            self::assertSame(200, $this->answer($path), $path);
        }

        foreach (['/member/1ada', '/member/ada%0A', '/member/ada%00', '/member/ada@example.com', '/copy/'.str_repeat('a', 129)] as $path) {
            self::assertSame(404, $this->answer($path), $path);
        }

        // PHP drops the whole form when it is over `post_max_size`.
        $this->client->request('POST', '/shelf/import', server: ['CONTENT_LENGTH' => '99999999999']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('too large', $this->main());
    }

    public function testTheReportOfAnImportIsReadByItsMemberOnly(): void
    {
        $this->as('ada');
        self::assertSame(303, $this->answer('/import/report'));
        self::assertResponseRedirects('/shelf/import');

        $file = (string) tempnam(sys_get_temp_dir(), 'shelf');
        file_put_contents($file, "objectid,own\n230802,1\n");
        $this->open('/import');
        self::assertStringContainsString('1 row read', $this->press('Import the file', ['import[file]' => $file]));
        unlink($file);

        $this->as('bob');
        self::assertSame(303, $this->answer('/import/report'));
        $this->as(null);
        self::assertSame(403, $this->answer('/import/report'));
        $this->as('ada');
        self::assertStringContainsString('1 row read', $this->open('/import/report'));
    }

    /**
     * A deployment may leave in a session something else than the report this version reads.
     */
    public function testAReportOfAnotherVersionLeadsBackToTheImport(): void
    {
        $this->as('ada');
        $this->open('/import');
        $session = $this->client->getRequest()->getSession();
        $session->set('tilttek_game_shelf.import.ada', new stdClass());
        $session->save();

        self::assertSame(303, $this->answer('/import/report'));
        self::assertResponseRedirects('/shelf/import');
    }
}
