<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContestBundle\Application\Ceremony;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\PublicPoll;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Stage;
use Tilttek\CosplayContestBundle\Infrastructure\Privacy\CosplayContestPrivacy;
use Tilttek\CosplayContestBundle\Tests\Functional\App\Log;
use Tilttek\CosplayContestBundle\Tests\Functional\App\TestKernel;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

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

    public function testWithoutAnyServiceOfTheApplicationEverybodyIsAVisitor(): void
    {
        $kernel = $this->boot(['contest_access' => null, 'contestant_directory' => null, 'badge_reader' => null, 'music_library' => null]);
        $this->tables($kernel);

        foreach ([Registry::class, Stage::class, JuryRoom::class, PublicPoll::class, Ceremony::class] as $service) {
            self::assertInstanceOf($service, $kernel->getContainer()->get($service));
        }

        $this->shows($kernel)->create(new Show(Registrations::of(Site::contest()), Site::timetable(), true));
        $status = static fn (string $path): int => $kernel->handle(Request::create('/contests'.$path))->getStatusCode();
        self::assertSame([200, 200, 200, 403, 403, 403], array_map($status, ['/', '/contest/gala', '/contest/gala/vote', '/contest/gala/enter', '/contest/gala/desk', '/new']));
    }

    /**
     * An empty APP_SECRET is found on the first page opened, not at the first vote.
     */
    public function testAnEmptySecretIsRefusedWhenThePageOpens(): void
    {
        $kernel = $this->boot(['vote_secret' => '%no_secret%']);
        $this->tables($kernel);
        $this->shows($kernel)->create(new Show(Registrations::of(Site::contest()), Site::timetable(), true));

        foreach (['/contest/gala', '/contest/gala/vote'] as $page) {
            self::assertSame(500, $kernel->handle(Request::create('/contests'.$page))->getStatusCode(), $page);
        }

        self::assertSame(200, $kernel->handle(Request::create('/contests/'))->getStatusCode());
        $log = $kernel->getContainer()->get('logger');
        self::assertInstanceOf(Log::class, $log);
        self::assertStringContainsString('secret', implode(' ', $log->lines));
    }

    /**
     * With a check of the origin in place of the session, the page of the vote still gives its token.
     */
    public function testTheVoteWithACheckOfTheOrigin(): void
    {
        $kernel = $this->boot(framework: ['csrf_protection' => ['enabled' => true, 'stateless_token_ids' => ['tilttek_cosplay_contest']]]);
        $this->tables($kernel);
        $show = new Show(Registrations::of(Site::contest()), Site::timetable(), true);
        $now = new DateTimeImmutable('2026-05-01 UTC');
        $this->shows($kernel)->create($show);
        $this->shows($kernel)->change('gala', static fn (Show $show): Show => $show->withRegistrations($show->registrations->register(Site::entry('e-1'), $now)->register(Site::entry('e-2', people: ['bob']), $now), ['e-1' => 'ada', 'e-2' => 'bob']));
        $clock = $kernel->getContainer()->get('clock');
        self::assertInstanceOf(MockClock::class, $clock);
        $clock->modify('2026-06-02 11:00 UTC');
        $page = $kernel->handle(Request::create('/contests/contest/gala/vote?badge=badge-7'));
        self::assertMatchesRegularExpression('/name="_token" value="([^"]+)"/', (string) $page->getContent());
        preg_match('/name="_token" value="([^"]+)"/', (string) $page->getContent(), $token);

        $location = '';

        foreach (['https://evil.example' => 403, 'http://localhost' => 303] as $origin => $status) {
            $answer = $kernel->handle(Request::create('/contests/contest/gala/vote/cast', 'POST', ['_token' => $token[1] ?? '', 'badge' => 'badge-7', 'entry' => 'e-1'], server: ['HTTP_ORIGIN' => $origin]));
            self::assertSame($status, $answer->getStatusCode(), $origin);
            $location = (string) $answer->headers->get('Location');
        }

        self::assertStringContainsString('saved', $location);
    }

    public function testTheTablesOfAnotherEntityManager(): void
    {
        $kernel = $this->boot(['entity_manager' => 'events'], manager: 'events');
        $this->tables($kernel, 'events');
        $this->shows($kernel)->create(new Show(Registrations::of(Site::contest())));
        self::assertSame(1, $this->shows($kernel)->count(false));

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
        $this->shows($kernel)->create(new Show(Registrations::of(Site::contest()), published: true));
        $registry = $kernel->getContainer()->get(Registry::class);
        self::assertInstanceOf(Registry::class, $registry);
        $registry->register('gala', Site::entry('e-1'), 'ada');
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $privacy = $container->get(CosplayContestPrivacy::class);
        self::assertInstanceOf(CosplayContestPrivacy::class, $privacy);
        self::assertArrayHasKey('contests', $privacy->export(DataSubject::fromString('ada')));
        $privacy->erase(DataSubject::fromString('ada'));
        self::assertSame([], $privacy->export(DataSubject::fromString('ada')));
    }

    public function testAProductionContainer(): void
    {
        $kernel = new TestKernel('prod', false);
        $this->kernel = $kernel;
        $kernel->boot();

        self::assertTrue($kernel->getContainer()->has(Registry::class));
    }

    /**
     * @param array<string, mixed> $bundle
     * @param array<string, mixed> $framework
     */
    private function boot(array $bundle = [], array $framework = [], string $manager = 'default'): TestKernel
    {
        $kernel = new TestKernel(bundle: $bundle, framework: $framework, manager: $manager);
        $this->kernel = $kernel;
        $kernel->boot();

        return $kernel;
    }

    private function shows(TestKernel $kernel): ShowStore
    {
        $shows = $kernel->getContainer()->get(ShowStore::class);
        self::assertInstanceOf(ShowStore::class, $shows);

        return $shows;
    }

    private function tables(TestKernel $kernel, string $manager = 'default'): void
    {
        $entities = $kernel->getContainer()->get('doctrine.orm.'.$manager.'_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entities);
        $tool = new SchemaTool($entities);
        $classes = $entities->getMetadataFactory()->getAllMetadata();
        self::assertCount(8, array_filter($classes, static fn (object $class): bool => str_starts_with($class->getName(), 'Tilttek')));
        $tool->createSchema($classes);
        self::assertSame([], $tool->getUpdateSchemaSql($classes));
    }
}
