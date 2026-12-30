<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\RandomCharacterBundle\Tests\Functional\App\Rolls;
use Tilttek\RandomCharacterBundle\Tests\Functional\App\Taker;

#[CoversNothing]
final class PagesTest extends PagesTestCase
{
    public function testTheButtonRollsACharacterAtItsOwnAddress(): void
    {
        $client = $this->browser();
        $client->request('GET', '/random/');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex');
        self::assertSelectorExists('optgroup[label="Lanterns in the Dark"] option[value="lanterns.wanderer"]');
        self::assertSelectorTextSame('option[value="lanterns.wanderer"]', 'Lanterns wanderer');
        self::assertSelectorNotExists('h2');

        $client->submitForm('Roll a character', ['rules' => 'lanterns.wanderer']);

        self::assertResponseStatusCodeSame(303);
        $address = (string) $client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('~^/random/lanterns\.wanderer\?seed=[0-9a-f]{32}#tilttek-random-character$~', $address);

        $first = $client->followRedirect()->filter('section')->html();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('h2#tilttek-random-character[tabindex="-1"]');
        self::assertSelectorExists('option[value="lanterns.wanderer"][selected]');
        self::assertSame($first, $client->request('GET', $address)->filter('section')->html());

        // Told once, when it was rolled, and not each time its address is opened.
        self::assertCount(1, $this->service(Rolls::class)->heard);
        self::assertFalse($this->service(Rolls::class)->heard[0]->seeded);
    }

    public function testACharacterIsShownWithItsNamesItsPointsAndItsSources(): void
    {
        $page = $this->browser()->request('GET', self::WANDERER.'?seed=shared');

        self::assertResponseIsSuccessful();
        self::assertSame(['Grit (GRT)', 'Wits'], $page->filter('tbody th')->each(static fn (Crawler $cell): string => trim($cell->text())));
        self::assertSelectorTextContains('section', '1 point is left, which no step could spend.');
        self::assertSelectorTextSame('h2', '<script>alert(1)</script>');
        self::assertSelectorNotExists('script');
        self::assertCount(2, $page->filter('dd[lang="fr"] li'));
        self::assertSame(['Name', 'Home', 'Kind', 'Far from', 'Traits', 'Age'], $page->filter('dt')->each(static fn (Crawler $term): string => $term->text()));
        self::assertSelectorTextContains('section', 'The names of the lanterns — owned');
        self::assertSelectorTextContains('ul.attribution', 'Lanterns in the Dark, by <b>its</b> author.');
        self::assertSelectorExists('ul.attribution a[rel="license"]');
        self::assertSelectorNotExists('section form');
    }

    public function testThePageIsInTheLanguageOfTheReader(): void
    {
        $page = $this->browser()->request('GET', self::WANDERER.'?seed=shared', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr']);

        self::assertSelectorTextSame('h1', 'Personnage au hasard');
        self::assertSame(['Cran (CRN)', 'Wits'], $page->filter('tbody th')->each(static fn (Crawler $cell): string => trim($cell->text())));
        self::assertSelectorExists('tbody th span[lang="en"]');
        self::assertSelectorExists('h2[lang="en"]');
        self::assertSelectorNotExists('dd[lang="fr"]');
        // The labels of a structured result are in the language of the page, inside a value in that of its table.
        self::assertCount(2, $page->filter('dd[lang="en"] dt[lang="fr"]'));
        self::assertSelectorTextContains('section', 'Il reste 1 point, qu’aucun pas n’a pu dépenser.');
    }

    public function testAnApplicationWithoutCsrfProtectionShowsItsCharacters(): void
    {
        $client = $this->browser([], 'nocsrf');
        $client->request('GET', self::WANDERER.'?seed=shared');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('h2#tilttek-random-character');
    }

    public function testNoAnswerIsKeptNorListed(): void
    {
        $client = $this->browser();

        foreach ([['GET', '/random/', 200], ['POST', '/random/', 303], ['GET', self::WANDERER.'?seed=a', 200], ['GET', self::WANDERER.'?seed=', 400]] as [$method, $address, $status]) {
            $client->request($method, $address, ['rules' => 'lanterns.wanderer']);
            self::assertResponseStatusCodeSame($status, $method.' '.$address);
            $headers = $client->getResponse()->headers;
            self::assertTrue($headers->hasCacheControlDirective('no-store'), $method.' '.$address);
            self::assertTrue($headers->hasCacheControlDirective('private'), $method.' '.$address);
            self::assertSame('noindex', $headers->get('X-Robots-Tag'), $method.' '.$address);
        }
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function addresses(): iterable
    {
        yield 'unknown rules' => ['/random/lanterns.nobody', 404];
        yield 'unknown rules with a seed' => ['/random/lanterns.nobody?seed=a', 404];
        yield 'rules without a seed' => [self::WANDERER, 200];
        yield 'an empty seed' => [self::WANDERER.'?seed=', 400];
        yield 'the longest seed' => [self::WANDERER.'?seed='.str_repeat('a', 256), 200];
        yield 'a seed too long' => [self::WANDERER.'?seed='.str_repeat('a', 257), 400];
        yield 'a seed that is not UTF-8' => [self::WANDERER.'?seed=%FF', 400];
        yield 'a list of seeds' => [self::WANDERER.'?seed[]=a', 400];
        yield 'rules that give no character' => ['/random/lanterns.unlucky?seed=a', 422];
        yield 'no taker' => [self::WANDERER.'/sheet', 405];
    }

    #[DataProvider('addresses')]
    public function testAnAddressThatGivesNoCharacterSaysSo(string $address, int $status): void
    {
        $this->browser()->request('GET', $address);

        self::assertResponseStatusCodeSame($status);
    }

    public function testARollThatFailsIsSaidOnThePage(): void
    {
        $client = $this->browser();
        $client->request('POST', '/random/', ['rules' => 'lanterns.unlucky']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('[data-slot="alert"]', 'These rules gave no character this time. Try again.');
        self::assertSame([], $this->service(Rolls::class)->heard);

        $client->request('POST', '/random/', ['rules' => 'nobody']);
        self::assertResponseStatusCodeSame(404);

        $client->request('POST', '/random/', ['rules' => ['lanterns.wanderer']]);
        self::assertResponseStatusCodeSame(400);
    }

    public function testThePagesAreOffUntilTheyAreEnabled(): void
    {
        $client = $this->browser(['pages' => ['enabled' => false]]);

        foreach ([['GET', '/random/'], ['POST', '/random/'], ['GET', self::WANDERER], ['POST', self::WANDERER.'/sheet']] as [$method, $address]) {
            $client->request($method, $address, ['rules' => 'lanterns.wanderer']);
            self::assertResponseStatusCodeSame(404, $method.' '.$address);
        }
    }

    public function testAnApplicationWithoutSystemsStarts(): void
    {
        $client = $this->browser([], 'bare');
        $client->request('GET', '/random/');
        self::assertResponseIsSuccessful();

        $client->request('GET', self::WANDERER.'?seed=a');
        self::assertResponseStatusCodeSame(422);
    }

    public function testWithoutRulesThePageSaysSo(): void
    {
        $this->browser(['rules' => []])->request('GET', '/random/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'There are no creation rules to roll a character with.');
        self::assertSelectorNotExists('form');
    }

    public function testTheRollsOfAnAddressAreLimited(): void
    {
        $client = $this->browser(['rate_limiter' => 'limiter.two']);
        // An address of its own for each run: the limiter keeps its counts in the cache.
        $client->setServerParameter('REMOTE_ADDR', '2001:db8::'.implode(':', str_split(bin2hex(random_bytes(8)), 4)));
        $client->request('POST', '/random/', ['rules' => 'lanterns.wanderer']);
        self::assertResponseStatusCodeSame(303);
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        $client->request('GET', self::WANDERER.'?seed=a');

        self::assertResponseStatusCodeSame(429);
        self::assertMatchesRegularExpression('/^[A-Z][a-z]{2}, \d{2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} GMT$/', (string) $client->getResponse()->headers->get('Retry-After'));

        $client->request('GET', '/random/');
        self::assertResponseIsSuccessful();
    }

    public function testTheApplicationMakesASheetOfTheCharacter(): void
    {
        $client = $this->browser(['character_taker' => Taker::class]);
        $client->request('GET', self::WANDERER.'?seed=shared');
        $client->submitForm('Make a character sheet');

        self::assertResponseRedirects('/sheets/1', 303);
        $taken = $this->service(Taker::class)->taken;
        self::assertCount(1, $taken);
        self::assertSame(['lanterns.wanderer', 'shared'], [$taken[0]->rules, $taken[0]->seed]);
        self::assertSame([], $this->service(Rolls::class)->heard);
    }

    public function testASheetIsRefused(): void
    {
        $client = $this->browser(['character_taker' => Taker::class]);
        $taker = $this->service(Taker::class);

        $client->request('POST', self::WANDERER.'/sheet', ['seed' => 'shared', '_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);

        $taker->refusal = 'You have ten characters already.';
        $client->request('GET', self::WANDERER.'?seed=shared');
        $client->submitForm('Make a character sheet');
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('section [data-slot="alert"]', 'You have ten characters already.');

        $taker->refusal = null;
        $form = $client->getCrawler()->selectButton('Make a character sheet')->form();
        $taker->may = false;
        $client->submit($form);
        self::assertResponseStatusCodeSame(403);
        self::assertSame([], $taker->taken);

        $client->request('GET', self::WANDERER.'?seed=shared');
        self::assertSelectorNotExists('section form');
    }

    public function testASheetIsMadeOnlyOfACharacterThatIsRolled(): void
    {
        $client = $this->browser(['character_taker' => Taker::class]);
        $token = $client->request('GET', self::WANDERER.'?seed=shared')->filter('input[name="_token"]')->attr('value');

        foreach ([[self::WANDERER, '', 400], [self::WANDERER, str_repeat('a', 257), 400], ['/random/lanterns.unlucky', 'shared', 422], ['/random/lanterns.nobody', 'shared', 404]] as [$address, $seed, $status]) {
            $client->request('POST', $address.'/sheet', ['seed' => $seed, '_token' => $token]);
            self::assertResponseStatusCodeSame($status, $address.' '.$seed);
        }

        self::assertSame([], $this->service(Taker::class)->taken);

        // The same token makes a sheet of a seed that gives a character: it is not what refused the others.
        $client->request('POST', self::WANDERER.'/sheet', ['seed' => 'shared', '_token' => $token]);
        self::assertResponseRedirects('/sheets/1', 303);
    }

    public function testASheetCountsForTheLimitOnceItsFormIsValid(): void
    {
        $client = $this->browser(['character_taker' => Taker::class, 'rate_limiter' => 'limiter.two']);
        $client->setServerParameter('REMOTE_ADDR', '2001:db8::'.implode(':', str_split(bin2hex(random_bytes(8)), 4)));

        $form = $client->request('GET', self::WANDERER.'?seed=shared')->selectButton('Make a character sheet')->form();
        $client->request('POST', self::WANDERER.'/sheet', ['seed' => 'shared', '_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);

        $client->submit($form);
        self::assertResponseRedirects('/sheets/1', 303);
        $client->submit($form);
        self::assertResponseStatusCodeSame(429);
        self::assertCount(1, $this->service(Taker::class)->taken);
    }

    public function testWithoutATakerThereIsNoSheet(): void
    {
        $this->browser()->request('POST', self::WANDERER.'/sheet', ['seed' => 'shared']);

        self::assertResponseStatusCodeSame(404);
    }
}
