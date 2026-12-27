<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Functional;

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
use Tilttek\GameCatalog\Details;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\PlayStatistics;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\PlayCatalog;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Infrastructure\Privacy\PlayLogPrivacy;
use Tilttek\PlayLogBundle\Tests\Functional\App\TestKernel;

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
        $kernel = $this->boot(['player_access' => null, 'player_directory' => null, 'player_consent' => null]);

        foreach ([PlayLog::class, PlayReader::class, PlayStatistics::class, Catalog::class] as $service) {
            self::assertInstanceOf($service, $kernel->getContainer()->get($service));
        }

        $this->tables($kernel);
        self::assertSame(403, $kernel->handle(Request::create('/plays/mine'))->getStatusCode());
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
        $log = $kernel->getContainer()->get(PlayLog::class);
        self::assertInstanceOf(PlayLog::class, $log);
        self::assertSame([], [...$log->plays(PlayQuery::ofMember('ada'), 5)]);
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
        $catalog = $kernel->getContainer()->get(Catalog::class);
        self::assertInstanceOf(Catalog::class, $catalog);
        $catalog->add('azul', new Details('Azul'));
        $log = $kernel->getContainer()->get(PlayLog::class);
        self::assertInstanceOf(PlayLog::class, $log);
        $log->record(new Play('one', 'azul', 'ada', [new Seat('ada')]));

        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $privacy = $container->get(PlayLogPrivacy::class);
        self::assertInstanceOf(PlayLogPrivacy::class, $privacy);
        self::assertArrayHasKey('plays', $privacy->export(DataSubject::fromString('ada')));
        $privacy->erase(DataSubject::fromString('ada'));
        self::assertSame([], $privacy->export(DataSubject::fromString('ada')));
    }

    public function testAProductionContainer(): void
    {
        $kernel = new TestKernel('prod', false);
        $this->kernel = $kernel;
        $kernel->boot();

        self::assertTrue($kernel->getContainer()->has(PlayLog::class));
        self::assertFalse($kernel->getContainer()->has(PlayCatalog::class));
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
        self::assertCount(3, array_filter($classes, static fn (object $class): bool => str_starts_with($class->getName(), 'Tilttek')));
        $tool->createSchema($classes);
        self::assertSame([], $tool->getUpdateSchemaSql($classes));
    }
}
