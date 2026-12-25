<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Application\SubjectErasure;
use Phil\PrivacyBundle\Application\SubjectExport;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;
use Tilttek\SessionSchedulerBundle\Application\MemberForgetter;
use Tilttek\SessionSchedulerBundle\Application\Reminders;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Tests\Functional\App\TestKernel;
use Tilttek\SessionSchedulerBundle\TilttekSessionSchedulerBundle;

/**
 * The container compiled as an application compiles it, with each choice it may make.
 */
#[CoversClass(TilttekSessionSchedulerBundle::class)]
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

    public function testABundleWithoutAnyServiceOfTheApplicationHasItsServices(): void
    {
        $none = array_fill_keys(['session_access', 'campaign_directory', 'member_directory', 'date_proposer', 'reminder_sender'], null);
        $kernel = $this->boot($none);

        foreach ([SessionScheduler::class, ScheduleChanges::class, ScheduleReader::class, MemberForgetter::class] as $service) {
            self::assertInstanceOf($service, $kernel->getContainer()->get($service));
        }

        self::assertFalse($kernel->getContainer()->has(Reminders::class));

        $this->tables($kernel);

        // Every screen is closed but the calendar feed, which opens to nobody yet.
        self::assertSame(403, $kernel->handle(Request::create('/sessions/coming'))->getStatusCode());
        self::assertSame(404, $kernel->handle(Request::create('/sessions/feed/'.str_repeat('a', 43).'.ics'))->getStatusCode());
    }

    public function testTheSchedulerRunsTheCommandEveryFiveMinutes(): void
    {
        $kernel = $this->boot(framework: ['scheduler' => true, 'messenger' => ['enabled' => true]]);
        $provider = $this->test($kernel)->get('scheduler.provider.tilttek_session_scheduler');
        self::assertInstanceOf(ScheduleProviderInterface::class, $provider);
        $messages = $provider->getSchedule()->getRecurringMessages();
        self::assertCount(1, $messages);
        self::assertStringContainsString('every 5 minutes', (string) $messages[0]->getTrigger());
        self::assertTrue($this->test($kernel)->has('messenger.transport.scheduler_tilttek_session_scheduler'));

        [$message] = [...$messages[0]->getMessages(new MessageContext('tilttek_session_scheduler', 'id', $messages[0]->getTrigger(), new DateTimeImmutable()))];
        self::assertStringContainsString('tilttek:session-scheduler:remind', json_encode((array) $message, \JSON_THROW_ON_ERROR));
    }

    public function testACronWithoutMessenger(): void
    {
        $kernel = $this->boot(['reminder_frequency' => null], ['scheduler' => false, 'messenger' => ['enabled' => false]]);
        $this->tables($kernel);
        $application = new Application($kernel);
        $application->setAutoExit(false);

        $command = new ApplicationTester($application);

        self::assertSame(0, $command->run(['command' => 'tilttek:session-scheduler:remind']));
        self::assertStringContainsString('0 reminder(s) handed over.', $command->getDisplay());
        self::assertStringContainsString('Hands over the reminders', $application->find('tilttek:session-scheduler:remind')->getDescription());
    }

    public function testTheTablesOfAnotherEntityManager(): void
    {
        $kernel = $this->boot(['entity_manager' => 'games'], manager: 'games');
        $default = $kernel->getContainer()->get('doctrine.orm.default_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $default);
        self::assertSame([], $default->getMetadataFactory()->getAllMetadata());
        $games = $kernel->getContainer()->get('doctrine.orm.games_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $games);
        $tool = new SchemaTool($games);
        $classes = $games->getMetadataFactory()->getAllMetadata();
        self::assertCount(6, $classes);
        $tool->createSchema($classes);
        self::assertSame([], $tool->getUpdateSchemaSql($classes));

        // The bundle reads there, not on the default connection, which has no table.
        $catalog = $kernel->getContainer()->get(ScheduleCatalog::class);
        self::assertInstanceOf(ScheduleCatalog::class, $catalog);
        self::assertSame(0, $catalog->countSeriesOf('ada'));
        $default = $kernel->getContainer()->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $default);
        self::assertSame([], $default->createSchemaManager()->introspectTables());
    }

    public function testTheExportAndTheErasureOfAnAccount(): void
    {
        $kernel = new TestKernel('privacy');
        $this->kernel = $kernel;
        $kernel->boot();
        $this->tables($kernel);
        $scheduler = $kernel->getContainer()->get(SessionScheduler::class);
        self::assertInstanceOf(SessionScheduler::class, $scheduler);
        $scheduler->createSeries(new Series('friday', 'crypt', 'gm', new DateTimeImmutable('2027-03-05 19:00 America/Toronto'), RecurrenceRule::parse('FREQ=WEEKLY'), ['ada', 'bob']));
        $export = $this->test($kernel)->get(SubjectExport::class);
        $erasure = $this->test($kernel)->get(SubjectErasure::class);
        self::assertInstanceOf(SubjectExport::class, $export);
        self::assertInstanceOf(SubjectErasure::class, $erasure);
        $ada = DataSubject::fromString('ada');
        $exported = static fn (): string => json_encode($export->export($ada), \JSON_THROW_ON_ERROR);

        self::assertStringContainsString('crypt', $exported());
        self::assertStringNotContainsString('bob', $exported());

        $erasure->erase($ada);

        self::assertStringNotContainsString('crypt', $exported());
        self::assertSame(['bob'], $scheduler->series('friday')->players);
    }

    public function testAProductionContainer(): void
    {
        $kernel = new TestKernel('prod', false);
        $this->kernel = $kernel;
        $kernel->boot();

        self::assertInstanceOf(SessionScheduler::class, $kernel->getContainer()->get(SessionScheduler::class));
    }

    /**
     * @param array<string, mixed> $bundle
     * @param array<string, mixed> $framework
     */
    private function boot(array $bundle = [], array $framework = [], string $manager = 'default'): TestKernel
    {
        $this->kernel = new TestKernel(bundle: $bundle, framework: $framework, manager: $manager);
        $this->kernel->boot();

        return $this->kernel;
    }

    private function tables(KernelInterface $kernel): void
    {
        $manager = $kernel->getContainer()->get('doctrine.orm.default_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $manager);
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());
    }

    private function test(KernelInterface $kernel): ContainerInterface
    {
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);

        return $container;
    }
}
