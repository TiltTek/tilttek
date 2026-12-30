<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\RandomCharacterBundle\Tests\Functional\App\SheetTaker;

/**
 * The taker the documentation shows, with the sheets of `tilttek/character-sheet`.
 */
#[CoversNothing]
final class SheetTest extends PagesTestCase
{
    public function testTheButtonPressedTwiceMakesOneSheetOfTheCharacterShown(): void
    {
        $client = $this->browser(['character_taker' => SheetTaker::class], 'sheets');
        $page = $client->request('GET', self::WANDERER.'?seed=shared');
        $values = $page->filter('tbody td')->each(static fn (Crawler $cell): int => (int) $cell->text());
        $form = $page->selectButton('Make a character sheet')->form();
        $id = SheetTaker::id('lanterns.wanderer', 'shared');

        $client->submit($form);
        self::assertResponseRedirects('/sheets/'.$id, 303);
        $client->submit($form);
        self::assertResponseRedirects('/sheets/'.$id, 303);

        $sheet = $this->service(CharacterSheets::class)->get($id);
        self::assertSame(['lanterns', SheetTaker::MEMBER, '<script>alert(1)</script>'], [$sheet->system, $sheet->owner, $sheet->name]);
        self::assertSame(array_combine(['grit', 'wits'], $values), $sheet->attributes);
        self::assertSame(1, $sheet->version);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unfit(): iterable
    {
        yield 'an attribute without a value' => ['lanterns.half'];
        yield 'no name' => ['lanterns.nameless'];
    }

    #[DataProvider('unfit')]
    public function testACharacterThatDoesNotFitTheSheetIsRefusedOnThePage(string $rules): void
    {
        $client = $this->browser(['character_taker' => SheetTaker::class], 'sheets');
        $client->request('GET', '/random/'.$rules.'?seed=shared');
        $client->submitForm('Make a character sheet');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('section [data-slot="alert"]', 'This character does not fit your sheet.');
    }

    public function testTheButtonNeedsNoSession(): void
    {
        $client = $this->browser(['character_taker' => SheetTaker::class], 'sheets');
        $client->request('GET', self::WANDERER.'?seed=shared');

        self::assertSelectorExists('section form input[name="_token"]');
        self::assertSame([], $client->getResponse()->headers->getCookies());
        self::assertFalse($client->getRequest()->getSession()->isStarted());

        // The same form, sent by a page of another site.
        $client->getHistory()->clear();
        $client->request('POST', self::WANDERER.'/sheet', ['seed' => 'shared', '_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'https://elsewhere.example']);
        self::assertResponseStatusCodeSame(403);
    }
}
