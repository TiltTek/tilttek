<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Functional;

use DateTimeImmutable;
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
use Tilttek\GameNight\Choice\GameChooser;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\NightPlays;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\NightForgetter;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Infrastructure\Privacy\GameNightPrivacy;
use Tilttek\GameNightBundle\Tests\Functional\App\TestKernel;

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
        $kernel = $this->boot(['night_access' => null, 'member_directory' => null, 'venues' => [], 'club_library' => null, 'shelf_reader' => null, 'play_journal' => null]);

        foreach ([GameNights::class, GameChooser::class, NightReader::class, NightForgetter::class, NightStore::class, NightCatalog::class, Catalog::class] as $service) {
            self::assertInstanceOf($service, $kernel->getContainer()->get($service));
        }

        self::assertFalse($kernel->getContainer()->has(NightPlays::class));
        $this->tables($kernel);

        foreach (['upcoming', 'mine', 'hosted', 'plan', 'night/one', 'night/one/played/azul'] as $path) {
            self::assertSame(403, $kernel->handle(Request::create('/nights/'.$path))->getStatusCode(), $path);
        }
    }

    public function testWithoutACatalogueTheErrorNamesIt(): void
    {
        $this->expectException(ServiceNotFoundException::class);
        $this->expectExceptionMessageMatches('/non-existent service "Tilttek.GameCatalog.Catalog"/');

        $this->boot(['catalog_store' => null]);
    }

    public function testTheTablesOfAnotherEntityManager(): void
    {
        $kernel = $this->boot(['entity_manager' => 'games'], 'games');
        $default = $kernel->getContainer()->get('doctrine.orm.default_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $default);
        self::assertSame([], $default->getMetadataFactory()->getAllMetadata());
        $this->tables($kernel, 'games');

        // The bundle reads there, not on the default connection, which has no table.
        $catalog = $kernel->getContainer()->get(NightCatalog::class);
        self::assertInstanceOf(NightCatalog::class, $catalog);
        self::assertSame(0, $catalog->count(NightQuery::all()));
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
        $nights = $kernel->getContainer()->get(GameNights::class);
        self::assertInstanceOf(GameNights::class, $nights);
        $nights->plan('one', new DateTimeImmutable('+1 day'), new DateTimeImmutable('+1 day +3 hours'), 'club', 'ada');

        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $privacy = $container->get(GameNightPrivacy::class);
        self::assertInstanceOf(GameNightPrivacy::class, $privacy);
        self::assertArrayHasKey('nights', $privacy->export(DataSubject::fromString('ada')));
        $privacy->erase(DataSubject::fromString('ada'));
        self::assertSame([], $privacy->export(DataSubject::fromString('ada')));
    }

    public function testAProductionContainer(): void
    {
        $kernel = new TestKernel('prod', false);
        $this->kernel = $kernel;
        $kernel->boot();

        self::assertTrue($kernel->getContainer()->has(GameNights::class));
        self::assertTrue($kernel->getContainer()->has(NightPlays::class));
    }

    /**
     * @param array<string, mixed> $bundle
     */
    private function boot(array $bundle = [], string $manager = 'default'): TestKernel
    {
        $kernel = new TestKernel(bundle: $bundle, manager: $manager);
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
