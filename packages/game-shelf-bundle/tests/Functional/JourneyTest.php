<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Functional;

use DOMElement;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tilttek\GameCatalog\ExternalId;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;

/**
 * What a member does from page to page, by the links and the buttons only: without a script.
 */
#[CoversNothing]
final class JourneyTest extends ScreensTestCase
{
    private string $file = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->as('ada');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if ('' !== $this->file) {
            unlink($this->file);
            $this->file = '';
        }
    }

    public function testACopyFromTheSearchToItsRemoval(): void
    {
        self::assertStringContainsString('Your shelf is empty.', $this->open('/mine'));
        self::assertStringContainsString('Search for a game to place it', $this->follow('Find a game to add'));

        $this->client->submitForm('Search', ['q' => 'AZ'], 'GET');
        self::assertStringContainsString('Games found Azul', $this->main());
        self::assertStringContainsString('Add a copy of Azul', $this->follow('Add to my shelf'));

        $page = $this->press('Save the copy', ['copy[edition]' => 'French <i>', 'copy[location]' => 'Attic', 'copy[bringable]' => false]);
        self::assertStringContainsString('Saved.', $page);
        self::assertStringContainsString('Azul Owned · edition: French <i> · kept: Attic · stays at home', $page);

        $this->follow('Edit');
        self::assertSame(['French <i>', 'Attic'], $this->values('main input[type="text"]', 'value'));
        self::assertStringContainsString('Azul Owned For trade', $this->press('Save the copy', ['copy[statuses][3]' => 'for_trade']));

        $page = $this->follow('Remove from my shelf');
        self::assertStringContainsString('Remove Azul from my shelf? ', $page.' ');
        self::assertStringContainsString('Azul Owned For trade · edition: French <i> · kept: Attic', $page);
        self::assertStringContainsString('This cannot be undone.', $page);
        self::assertCount(1, $this->shelves->shelf('ada')->copies());

        self::assertStringContainsString('Azul Owned', $this->follow('Cancel'));
        $this->follow('Remove from my shelf');
        self::assertStringContainsString('Saved. Your shelf is empty.', $this->press('Remove the copy'));
        self::assertSame([], $this->shelves->shelf('ada')->copies());
        self::assertSame(['CopyAdded', 'CopyRemoved'], $this->listener()->told());
    }

    public function testAWishFromTheSearchToItsRemoval(): void
    {
        self::assertStringContainsString('Your wishlist is empty.', $this->open('/wishes'));

        foreach (['azul', 'chess', 'go'] as $game) {
            $this->open('/games?q='.$game);
            $this->follow('Wish it');
            $this->press('Save the wish');
        }

        self::assertSame(['Azul', 'Chess <b>', 'Go'], $this->texts('ol strong'));
        self::assertSame(['Move down', 'Move up', 'Move down', 'Move up'], $this->texts('ol button'));

        $this->client->submit($this->client->getCrawler()->filter('ol button')->eq(3)->form());
        $this->client->followRedirect();
        self::assertSame(['Azul', 'Go', 'Chess <b>'], $this->texts('ol strong'));
        $this->client->submit($this->client->getCrawler()->filter('ol button')->eq(0)->form());
        $this->client->followRedirect();
        self::assertSame(['Go', 'Azul', 'Chess <b>'], $this->texts('ol strong'));

        $this->open('/game/chess/wish');
        self::assertStringContainsString('Edit the wish of Chess <b>', $this->main());
        $this->press('Save the wish', ['wish[kinds][1]' => 'want_to_buy', 'wish[level]' => '1']);
        self::assertSame(['Chess <b>', 'Go', 'Azul'], $this->texts('ol strong'));
        self::assertStringContainsString('Chess <b> · Must have On my wishlist To buy', $this->main());

        $page = $this->follow('Remove from my wishlist');
        self::assertStringContainsString('Remove Chess <b> from my wishlist?', $page);
        self::assertStringContainsString('Chess <b> · Must have On my wishlist To buy', $page);
        self::assertSame(['Go', 'Azul', 'Chess <b>'], array_map($this->title(...), $this->shelves->shelf('ada')->wishes()));
        $this->press('Remove the wish');
        self::assertSame(['Go', 'Azul'], $this->texts('ol strong'));

        self::assertStringContainsString('Add a copy of Go', $this->follow('Add to my shelf'));
    }

    private function title(Wish $wish): string
    {
        return $this->games()->titles[$wish->game];
    }

    public function testANoteFromTheSearchToItsRemoval(): void
    {
        $this->open('/games?q=azul');
        self::assertStringContainsString('My note on Azul', $this->follow('My note'));
        $page = $this->press('Save the note', ['note[rating]' => '8', 'note[plays]' => '2', 'note[tags]' => 'family; short', 'note[comment]' => "Great <b>\nwith four"]);
        self::assertStringContainsString('Azul · rated 8 out of 10 · played 2 times', $page);
        self::assertStringContainsString('Tags: family, short', $page);
        self::assertStringContainsString("Great &lt;b&gt;\nwith four", $this->html());

        $page = $this->follow('Delete the note');
        self::assertStringContainsString('Delete my note on Azul?', $page);
        self::assertStringContainsString('rated 8 out of 10 · played 2 times', $page);
        self::assertStringContainsString("Great &lt;b&gt;\nwith four", $this->html());
        self::assertNotNull($this->shelves->shelf('ada')->note('azul'));

        self::assertStringContainsString('You have no note yet.', $this->press('Delete the note'));
        self::assertNull($this->shelves->shelf('ada')->note('azul'));

        // A note emptied by hand goes as well, as its page says.
        $this->shelves->note('ada', new Note('azul', 8));
        self::assertStringContainsString('A note left empty is deleted.', $this->open('/game/azul/note'));
        self::assertStringContainsString('You have no note yet.', $this->press('Save the note', ['note[rating]' => '']));
    }

    /**
     * The removal comes back to the page of the list it started from.
     */
    public function testTheRemovalKeepsThePageOfTheList(): void
    {
        for ($number = 1; $number <= 52; ++$number) {
            $this->shelves->place('ada', new Copy('box-'.$number, 'azul', edition: 'n'.$number));
        }

        $this->open('/mine?page=2');
        self::assertSame(['/shelf/copy/box-51/remove?page=2', '/shelf/copy/box-52/remove?page=2'], array_values(array_filter($this->values('main a', 'href'), static fn (string $address): bool => str_contains($address, '/copy/') && str_contains($address, '/remove'))));
        $this->follow('Remove from my shelf');
        self::assertContains('/shelf/mine?page=2', $this->values('main a', 'href'));
        $page = $this->press('Remove the copy');
        self::assertStringContainsString('Page 2 of 2', $page);
        self::assertStringNotContainsString('n51', $page);

        $this->open('/copy/box-1/remove?page=2x');
        self::assertSame(['1'], $this->values('main input[name="page"]', 'value'));
        self::assertContains('/shelf/mine', $this->values('main a', 'href'));
    }

    public function testTheCopiesByStatus(): void
    {
        $this->place('ada');
        $this->shelves->place('ada', new Copy('box-2', 'go', [CopyStatus::Preordered]));

        self::assertStringContainsString('All (2) Owned (1) Preordered (1)', $this->open('/mine'));
        $page = $this->follow('Preordered (1)');
        self::assertStringContainsString('Go Preordered', $page);
        self::assertStringNotContainsString('Azul', $page);
        self::assertStringContainsString('No copy has this status.', $this->open('/mine?status=for_trade'));
        $this->open('/mine?status=lost');
        self::assertSame(['Azul', 'Go'], $this->texts('li strong'));
    }

    public function testTheSharingAndTheShelfAsTheOthersSeeIt(): void
    {
        $this->place('ada', location: 'Attic');
        $this->shelves->wish('ada', new Wish('go'));

        self::assertStringNotContainsString('as the other members see it', $this->open('/sharing'));
        $page = $this->press('Save my choices', ['sharing[shelf]' => 'members', 'sharing[wishlist]' => 'public', 'sharing[nights]' => '1']);
        self::assertStringContainsString('Saved.', $page);
        self::assertTrue($this->service(ShelfRegistry::class)->showsAtNights('ada'));

        $page = $this->follow('See my shelf as the other members see it');
        self::assertStringContainsString('The games of Ada <b>', $page);
        self::assertStringContainsString('This is your shelf as the other members see it.', $page);
        self::assertStringContainsString('Azul Owned', $page);
        self::assertStringNotContainsString('Attic', $this->html());
        self::assertStringContainsString('Go · No level', $this->follow('Wishlist'));

        $this->follow('Change who sees it');
        $this->press('Save my choices', ['sharing[shelf]' => 'private', 'sharing[wishlist]' => 'private', 'sharing[nights]' => false]);
        self::assertFalse($this->service(ShelfRegistry::class)->showsAtNights('ada'));

        foreach (['/member/ada', '/member/ada/wishes'] as $path) {
            self::assertSame(303, $this->answer($path));
            self::assertResponseRedirects('/shelf/sharing');
        }
    }

    public function testACollectionImportedThenSynchronized(): void
    {
        $this->shelves->note('ada', new Note('azul', plays: 12));
        $page = $this->import("objectid,own,numplays\n230802,1,0\n171,1,3\n999,1,0\n", 'add');
        self::assertStringContainsString('3 rows read', $page);
        self::assertStringContainsString('Copies: 2 added, 0 updated', $page);
        self::assertStringContainsString('1 number of plays changed', $page);
        self::assertStringContainsString('1 game is not in our catalogue', $page);
        self::assertSame([12, 3], [$this->shelves->shelf('ada')->note('azul')?->plays, $this->shelves->shelf('ada')->note('chess')?->plays]);
        self::assertContains('https://boardgamegeek.com/boardgame/999', $this->values('main a[rel="noopener noreferrer"]', 'href'));

        $page = $this->import("objectid,own\n230802,1\n", 'synchronize');
        self::assertStringContainsString('1 copy marked as previously owned', $page);
        self::assertSame([CopyStatus::PreviouslyOwned], $this->shelves->shelf('ada')->copy('chess')?->statuses);

        $page = $this->import("objectid,own\n230802,1\n188,perhaps\n", 'synchronize');
        self::assertStringContainsString('Nothing was removed from your shelf, because row 3 of the file could not be read', $page);
        self::assertStringContainsString('1 row could not be read', $page);
        self::assertStringContainsString('the header being row 1: 3.', $page);
        self::assertSame([CopyStatus::Owned], $this->shelves->shelf('ada')->copy('azul')?->statuses);
    }

    /**
     * A member who gave their last games away: a file that owns nothing removes nothing, and says where to do it.
     */
    public function testAllTheCopiesAreRemovedAtOnceOnceConfirmed(): void
    {
        $this->shelves->place('ada', new Copy('azul', 'azul', imported: true));
        $this->shelves->place('ada', new Copy('box', 'azul', edition: 'French'));
        $this->shelves->wish('ada', new Wish('go'));
        $this->shelves->note('ada', new Note('azul', 8));

        $page = $this->import("objectid,own\n", 'synchronize');
        self::assertStringContainsString('Nothing was removed from your shelf: the file names no game you own', $page);
        self::assertStringContainsString('choose “Remove all my copies”', $page);
        self::assertCount(2, $this->shelves->shelf('ada')->copies());

        $this->follow('See my shelf');
        $page = $this->follow('Remove all my copies');
        self::assertStringContainsString('Your 2 copies go with their statuses', $page);
        self::assertStringContainsString('This cannot be undone.', $page);
        self::assertStringContainsString('Your wishlist, your notes', $page);
        self::assertContains('/shelf/export/copies.csv', $this->values('main a', 'href'));
        self::assertStringContainsString('All (2)', $this->follow('Cancel'));

        // A copy placed in another window meanwhile is never removed unseen.
        $this->follow('Remove all my copies');
        $this->place('ada', 'new', 'go');
        self::assertStringContainsString('Your shelf changed meanwhile', $this->press('Remove all my copies'));
        self::assertCount(3, $this->shelves->shelf('ada')->copies());

        self::assertStringContainsString('Your 3 copies', $this->follow('Remove all my copies'));
        self::assertStringContainsString('Saved. Your shelf is empty.', $this->press('Remove all my copies'));
        $shelf = $this->shelves->shelf('ada');
        self::assertSame([0, 1, 1], [\count($shelf->copies()), \count($shelf->wishes()), \count($shelf->notes())]);
        self::assertStringNotContainsString('Remove all my copies', $this->main());
        self::assertSame(303, $this->answer('/mine/remove'));
        self::assertResponseRedirects('/shelf/mine');
    }

    public function testTheRowsHoldingBackASynchronizationAreCounted(): void
    {
        self::assertStringContainsString('because row 3 of the file and 1 more could not be read', $this->import("objectid,own\n171,1\nx,1\ny,1\n", 'synchronize'));
        self::assertStringContainsString('the file does not say which games you own', $this->import("objectid,wishlist\n171,1\n", 'synchronize'));
        self::assertStringNotContainsString('Nothing was removed', $this->import("objectid,own\n171,1\n171,1\n", 'synchronize'));
        self::assertStringContainsString('1 row names a game already read. The import places one copy of each game', $this->main());
    }

    /**
     * The games left out are named by their title, and the rest is counted.
     */
    public function testTheReportNamesTheGamesLeftOut(): void
    {
        $page = $this->import("objectid,own,prevowned\n171,1,1\n230802,1,0\n", 'add');
        self::assertStringContainsString('1 game was left out Chess <b>. Their statuses do not go together', $page);
        self::assertStringNotContainsString('more', $page);
        self::assertStringContainsString('Chess &lt;b&gt;', $this->html());

        $lines = "objectid,own,prevowned\n";
        for ($number = 1; $number <= 102; ++$number) {
            $id = 5000 + $number;
            $this->catalog->add('both-'.$number, $this->catalog->get('go')->details(), [ExternalId::boardGameGeek($id)]);
            $this->games()->titles['both-'.$number] = 'Both '.$number;
            $lines .= $id.",1,1\n";
        }

        $page = $this->import($lines, 'add');
        self::assertStringContainsString('102 games were left out Both 1, Both 2,', $page);
        self::assertStringContainsString('Both 100 and 2 more.', $page);
    }

    private function import(string $contents, string $mode): string
    {
        $this->open('/import');

        return $this->press('Import the file', ['import[file]' => $this->upload($contents), 'import[mode]' => $mode]);
    }

    private function upload(string $contents): string
    {
        $this->file = '' === $this->file ? (string) tempnam(sys_get_temp_dir(), 'shelf') : $this->file;
        file_put_contents($this->file, $contents);

        return $this->file;
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function hostile(): iterable
    {
        yield 'no collection' => ['<script>alert(1)</script>', 'The file could not be read.'];
        yield 'an image' => ["\x89PNG\r\n\x1A\n\0\0", 'The file could not be read.'];
        yield 'too many rows' => ["objectid,own\n".str_repeat("230802,1\n", 20_001), 'The file could not be read.'];
        yield 'too heavy' => [str_repeat('a', 2_097_153), 'The file is too large'];
        yield 'empty' => ['', 'empty file is not allowed'];
    }

    #[DataProvider('hostile')]
    public function testAFileRefusedSaysWhyAndChangesNothing(string $contents, string $reason): void
    {
        $this->open('/import');

        self::assertStringContainsString($reason, $this->refused('Import the file', ['import[file]' => $this->upload($contents)]));
        self::assertSame(0, $this->shelves->shelf('ada')->version);
    }

    public function testThePartsOfTheShelfInCsv(): void
    {
        $this->shelves->place('ada', new Copy('box', 'azul', edition: '=1+1', location: 'Attic'));
        $this->shelves->wish('ada', new Wish('go', [WishKind::WantToBuy], WishLevel::MustHave));
        $this->shelves->note('ada', new Note('azul', 8, '@SUM(A1)'));

        foreach (['copies' => ["'=1+1", 'Attic'], 'wishlist' => ['go'], 'notes' => ["'@SUM(A1)"]] as $part => $texts) {
            self::assertSame(200, $this->answer('/export/'.$part.'.csv'));
            self::assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
            self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename='.$part.'.csv');
            self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
            self::assertResponseHeaderSame('Cache-Control', 'no-store, private');

            foreach ($texts as $text) {
                self::assertStringContainsString($text, $this->html());
            }
        }

        self::assertSame(404, $this->answer('/export/all.csv'));
    }

    public function testAFormRefusedSaysItsReasonOnTheField(): void
    {
        $this->open('/game/azul/copy');
        $this->uncheck();
        self::assertStringContainsString('Choose one status at least.', $this->refused('Save the copy'));
        $this->assertGroupsAreDescribed(1);

        $this->open('/game/azul/wish');
        $this->uncheck();
        self::assertStringContainsString('Choose one box at least.', $this->refused('Save the wish'));
        $this->assertGroupsAreDescribed(1);

        $this->client->request('GET', '/shelf/game/azul/wish', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        $this->uncheck();
        $this->client->submitForm('Enregistrer le souhait', serverParameters: ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        self::assertStringContainsString('Cochez au moins une case.', $this->main());

        self::assertSame(422, $this->answer('/game/azul/note', 'POST', ['note' => ['rating' => '11']]));
        self::assertSame(0, $this->shelves->shelf('ada')->version);
    }

    private function uncheck(): void
    {
        foreach ($this->client->getCrawler()->filter('input[type="checkbox"]') as $box) {
            self::assertInstanceOf(DOMElement::class, $box);
            $box->removeAttribute('checked');
        }
    }

    /**
     * Each text a group names exists in the page, once.
     */
    private function assertGroupsAreDescribed(int $errors): void
    {
        $described = array_merge(...array_map(static fn (string $ids): array => explode(' ', $ids), $this->values('fieldset[aria-describedby]', 'aria-describedby')));
        self::assertCount($errors, array_filter($described, static fn (string $id): bool => str_contains($id, '_error')));

        foreach ($described as $id) {
            self::assertCount(1, $this->client->getCrawler()->filter('[id="'.$id.'"]'), $id);
        }

        $ids = $this->values('main [id]', 'id');
        self::assertSame($ids, array_values(array_unique($ids)));
    }

    public function testAFormSentTwiceAddsOneCopy(): void
    {
        $this->open('/game/azul/copy');
        $form = $this->client->getCrawler()->selectButton('Save the copy')->form();
        $this->client->submit($form);
        $this->client->submit($form);

        self::assertCount(1, $this->shelves->shelf('ada')->copies());
    }

    public function testAKeyMadeByHandNeverTakesTheBoxOfAnImport(): void
    {
        $this->shelves->place('ada', new Copy('go', 'go', imported: true));
        $this->open('/game/azul/copy');
        $this->press('Save the copy', ['copy[key]' => 'go']);

        self::assertSame(['go', 'azul'], array_map(static fn (Copy $copy): string => $copy->game, $this->shelves->shelf('ada')->copies()));
    }

    public function testASearchReachesTheIndexClean(): void
    {
        foreach (['a%00b' => 'a b', '%20%C2%A0az%0Aul%20' => 'az ul', '%FFaz' => '?az', str_repeat('%C3%A9', 201) => str_repeat('é', 200)] as $typed => $searched) {
            $this->games()->searched = [];
            self::assertStringContainsString('No game found.', $this->open('/games?q='.$typed));
            self::assertSame([$searched], $this->games()->searched);
        }

        $this->games()->searched = [];
        $this->open('/games?q=%20');
        self::assertSame([], $this->games()->searched);

        $this->open('/games?q='.rawurlencode('"><script>alert(1)</script>'));
        self::assertStringNotContainsString('<script', $this->html());

        for ($number = 1; $number <= 30; ++$number) {
            $this->games()->titles['many-'.$number] = 'Many '.$number;
        }
        $this->open('/games?q=many');
        self::assertCount(20, $this->texts('main li strong'));
    }

    public function testThePageSaysWhyAButtonWasRefused(): void
    {
        foreach (['stale' => 'Your shelf changed meanwhile', 'refused' => 'did not take this change', 'invalid' => 'A value is too long'] as $reason => $text) {
            self::assertStringContainsString($text, $this->open('/mine?refused='.$reason));
        }

        foreach (['game', 'file', '<b>'] as $reason) {
            $this->open('/mine?refused='.rawurlencode($reason));
            self::assertSame([], $this->texts('[data-slot="alert"]'));
        }

        // A copy that went in another window meanwhile.
        $this->place('ada');
        $this->open('/copy/box/remove?page=3');
        $this->shelves->remove('ada', 'box');
        self::assertStringContainsString('what you were changing is no longer there', $this->press('Remove the copy'));
        self::assertSame('/shelf/mine?page=3&refused=refused', $this->client->getRequest()->getRequestUri());
    }

    public function testAListenerThatFailsDoesNotStopThePage(): void
    {
        $this->listener()->does = static fn (): never => throw new RuntimeException('Down.');

        $this->open('/game/azul/copy');
        self::assertStringContainsString('Saved.', $this->press('Save the copy'));
        self::assertCount(1, $this->shelves->shelf('ada')->copies());
    }

    /**
     * Every page in the two languages, on a shelf that holds all it can: no key without its text, no style nor script in
     * the page.
     */
    public function testEveryPageInTheTwoLanguages(): void
    {
        $this->shelves->place('ada', new Copy('box', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade], '<script>1</script>', '<script>2</script>', false));
        $this->shelves->wish('ada', new Wish('go', [WishKind::WantToPlay], WishLevel::DontBuy));
        $this->shelves->note('ada', new Note('azul', 8, '<script>3</script>', ['<script>4'], 3));
        $this->shelves->share('ada', Visibility::Public, Visibility::Public);

        foreach (['en', 'fr'] as $locale) {
            foreach (['/mine', '/games', '/games?q=azul', '/game/azul/copy', '/copy/box', '/copy/box/remove', '/mine/remove', '/wishes', '/game/go/wish', '/game/go/wish/remove', '/notes', '/game/azul/note', '/game/azul/note/remove', '/sharing', '/import', '/member/ada', '/member/ada/wishes'] as $path) {
                $this->client->request('GET', '/shelf'.$path, server: ['HTTP_ACCEPT_LANGUAGE' => $locale]);
                self::assertResponseIsSuccessful($path);
                self::assertSame($locale, $this->client->getRequest()->getLocale());
                self::assertDoesNotMatchRegularExpression('/<script|<style|\sstyle="|\son\w+="/', $this->html(), $path);
                self::assertDoesNotMatchRegularExpression('/\b(?:mine|copy|copy_remove|copies_remove|wishes|wish|wish_remove|notes|note|note_remove|games|sharing|import|member|nav|pages|status|kind|level|visibility)\.[a-z]\w*\b/', $this->client->getCrawler()->filter('body')->text(), $path);
                self::assertCount(1, $this->texts('h1'), $path);
                self::assertSame([], array_diff(array_merge(...array_map(static fn (string $ids): array => explode(' ', $ids), $this->values('[aria-describedby]', 'aria-describedby'))), $this->values('[id]', 'id')), $path);
                self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
            }
        }

        self::assertSame(200, $this->answer('/_assets/game-shelf.css'));
        self::assertResponseHeaderSame('Content-Type', 'text/css; charset=UTF-8');
        self::assertStringContainsString('public', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }
}
