<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Functional;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\ExternalId;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Tests\Functional\App\TestKernel;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Access;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Games;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Listener;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Members;

/**
 * An application with four games, the last of them hidden since.
 */
abstract class ScreensTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected GameShelves $shelves;

    protected Catalog $catalog;

    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();

        $manager = $this->service(EntityManagerInterface::class, 'doctrine.orm.default_entity_manager');
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());

        $this->catalog = $this->service(Catalog::class);
        $this->catalog->add('azul', new Details('Azul'), [ExternalId::boardGameGeek(230802)]);
        $this->catalog->add('chess', new Details('Chess <b>'), [ExternalId::boardGameGeek(171)]);
        $this->catalog->add('go', new Details('Go'), [ExternalId::boardGameGeek(188)]);
        $this->catalog->add('old', new Details('Old game'));

        $this->shelves = $this->service(GameShelves::class);
    }

    /**
     * Places a copy on the shelf of a member.
     */
    protected function place(string $member, string $id = 'box', string $game = 'azul', ?string $location = null): Shelf
    {
        return $this->shelves->place($member, new Copy($id, $game, location: $location));
    }

    protected function as(?string $member): void
    {
        $this->access()->member = $member;
    }

    protected function access(): Access
    {
        return $this->service(Access::class);
    }

    protected function members(): Members
    {
        return $this->service(Members::class);
    }

    protected function games(): Games
    {
        return $this->service(Games::class);
    }

    /**
     * A listener of the application, told of what the shelves dispatch.
     */
    protected function listener(): Listener
    {
        return $this->service(Listener::class);
    }

    protected function connection(): Connection
    {
        return $this->service(Connection::class, 'doctrine.dbal.default_connection');
    }

    /**
     * Opens a page, which answers 200, and gives the words of its `main`.
     */
    protected function open(string $path): string
    {
        $this->client->request('GET', '/shelf'.$path);
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    /**
     * @param array<string, mixed> $fields
     */
    protected function answer(string $path, string $method = 'GET', array $fields = []): int
    {
        $this->client->request($method, '/shelf'.$path, $fields);

        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * Presses the button of a page, follows it and gives the words of the page it goes to.
     *
     * @param array<string, mixed> $fields
     */
    protected function press(string $button, array $fields = []): string
    {
        $this->client->submitForm($button, $fields);
        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    /**
     * Sends a form that is refused, and gives the words of the page.
     *
     * @param array<string, mixed> $fields
     */
    protected function refused(string $button, array $fields = []): string
    {
        $this->client->submitForm($button, $fields);
        self::assertResponseStatusCodeSame(422);

        return $this->main();
    }

    protected function follow(string $link): string
    {
        $this->client->clickLink($link);
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    /**
     * The words of the page's `main`, its spaces made one.
     */
    protected function main(): string
    {
        return str_replace(["\u{202F}", "\u{A0}"], ' ', $this->client->getCrawler()->filter('main')->text());
    }

    protected function html(): string
    {
        return (string) $this->client->getResponse()->getContent();
    }

    /**
     * A valid token of the forms of one button, for the session of the client.
     */
    protected function token(): string
    {
        $member = $this->access()->member;
        $this->as('tess');
        $this->place('tess');
        $this->client->request('GET', '/shelf/copy/box/remove');
        $token = (string) $this->client->getCrawler()->filter('input[name="_token"]')->attr('value');
        $this->as($member);

        return $token;
    }

    /**
     * @return list<string>
     */
    protected function values(string $selector, string $attribute): array
    {
        return $this->client->getCrawler()->filter($selector)->each(static fn (Crawler $node): string => (string) $node->attr($attribute));
    }

    /**
     * @return list<string>
     */
    protected function texts(string $selector): array
    {
        return $this->client->getCrawler()->filter($selector)->each(static fn (Crawler $node): string => $node->text());
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function service(string $class, ?string $id = null): object
    {
        $service = self::getContainer()->get($id ?? $class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
