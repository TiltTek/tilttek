<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Functional;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelfBundle\Application\CollectionImports;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;
use Tilttek\GameShelfBundle\Application\NightGames;
use Tilttek\GameShelfBundle\Application\Sharing;
use Tilttek\GameShelfBundle\Application\ShelfForgetter;
use Tilttek\GameShelfBundle\Infrastructure\Privacy\GameShelfPrivacy;
use Tilttek\GameShelfBundle\Tests\Functional\App\TestKernel;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Access;

#[CoversNothing]
final class ContainerTest extends TestCase
{
    private ?TestKernel $kernel = null;

    #[Override]
    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
        restore_exception_handler();
    }

    public function testACatalogueIsEnoughAndEveryPageIsClosed(): void
    {
        $kernel = $this->boot(['shelf_access' => null, 'member_directory' => null, 'game_index' => null]);

        foreach ([GameShelves::class, Sharing::class, NightGames::class, ShelfForgetter::class, ShelfStore::class, ShelfRegistry::class, Catalog::class, CollectionImports::class] as $service) {
            self::assertInstanceOf($service, $kernel->getContainer()->get($service));
        }

        $this->tables($kernel);

        foreach (['mine', 'wishes', 'notes', 'games', 'sharing', 'import', 'import/report', 'export/copies.csv', 'member/ada', 'member/ada/wishes', 'game/azul/copy', 'copy/box', 'copy/box/remove'] as $path) {
            self::assertSame(403, $kernel->handle(Request::create('/shelf/'.$path))->getStatusCode(), $path);
        }
    }

    public function testWithoutACatalogueTheErrorNamesIt(): void
    {
        $this->expectException(ServiceNotFoundException::class);
        $this->expectExceptionMessageMatches('/non-existent service "Tilttek.GameCatalog.Catalog"/');

        $this->boot(['catalog_store' => null]);
    }

    /**
     * The catalogue is then a service of the application, and no file can be matched with its games.
     */
    public function testACatalogueOfTheApplicationImportsNothing(): void
    {
        $kernel = $this->boot(['catalog_store' => null], ownCatalog: true);
        $this->tables($kernel);
        $access = $kernel->getContainer()->get(Access::class);
        self::assertInstanceOf(Access::class, $access);
        $access->member = 'ada';

        self::assertFalse($kernel->getContainer()->has(CollectionImports::class));
        self::assertSame(404, $kernel->handle(Request::create('/shelf/import'))->getStatusCode());
        $page = $kernel->handle(Request::create('/shelf/mine'));
        self::assertSame(200, $page->getStatusCode());
        self::assertStringNotContainsString('/shelf/import', (string) $page->getContent());
    }

    public function testTheTablesOfAnotherEntityManager(): void
    {
        $kernel = $this->boot(['entity_manager' => 'games'], 'games');
        $default = $kernel->getContainer()->get('doctrine.orm.default_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $default);
        self::assertSame([], $default->getMetadataFactory()->getAllMetadata());
        $this->tables($kernel, 'games');

        // The bundle reads there, not on the default connection, which has no table.
        $store = $kernel->getContainer()->get(ShelfStore::class);
        self::assertInstanceOf(ShelfStore::class, $store);
        self::assertSame(1, $store->save(new Shelf('ada'))->version);

        $connection = $kernel->getContainer()->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        self::assertSame([], $connection->createSchemaManager()->introspectTables());
    }

    public function testTheExportAndTheErasureOfAnAccount(): void
    {
        $kernel = new TestKernel('privacy');
        $this->kernel = $kernel;
        $kernel->boot();
        $this->tables($kernel);

        $shelves = $kernel->getContainer()->get(GameShelves::class);
        self::assertInstanceOf(GameShelves::class, $shelves);
        $shelves->share('ada', Visibility::Private, Visibility::Private);

        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $privacy = $container->get(GameShelfPrivacy::class);
        self::assertInstanceOf(GameShelfPrivacy::class, $privacy);
        self::assertArrayHasKey('copies', $privacy->export(DataSubject::fromString('ada')));
        $privacy->erase(DataSubject::fromString('ada'));
        self::assertSame([], $privacy->export(DataSubject::fromString('ada')));
    }

    public function testAProductionContainer(): void
    {
        $kernel = new TestKernel('prod', false);
        $this->kernel = $kernel;
        $kernel->boot();

        self::assertTrue($kernel->getContainer()->has(GameShelves::class));
    }

    /**
     * @param array<string, mixed> $bundle
     */
    private function boot(array $bundle = [], string $manager = 'default', bool $ownCatalog = false): TestKernel
    {
        $kernel = new TestKernel(bundle: $bundle, manager: $manager, ownCatalog: $ownCatalog);
        $this->kernel = $kernel;
        $kernel->boot();

        return $kernel;
    }

    private function tables(KernelInterface $kernel, string $manager = 'default'): void
    {
        $entities = $kernel->getContainer()->get('doctrine.orm.'.$manager.'_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entities);
        $tool = new SchemaTool($entities);
        $classes = $entities->getMetadataFactory()->getAllMetadata();
        self::assertCount(4, array_filter($classes, static fn (object $class): bool => str_starts_with($class->getName(), 'Tilttek')));
        $tool->createSchema($classes);
        self::assertSame([], $tool->getUpdateSchemaSql($classes));
    }
}
