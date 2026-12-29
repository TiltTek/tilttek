<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Application\SubjectErasure;
use Phil\PrivacyBundle\Application\SubjectExport;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\ReadingProgress\Block;
use Phil\ReadingProgress\Document;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tilttek\ReadingQuests\ReadingSteps;
use Tilttek\ReadingQuestsBundle\Application\ReaderGoals;
use Tilttek\ReadingQuestsBundle\Application\ReadingTracker;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Tests\Functional\App\HeardEvents;
use Tilttek\ReadingQuestsBundle\Tests\Functional\App\TestKernel;
use Tilttek\ReadingQuestsBundle\TilttekReadingQuestsBundle;

/**
 * The bundle in an application: the reading tables in the schema the ORM generates, a book read to its end and read
 * again, the events heard by a listener of the application, a yearly goal read from the activity journal, and a reader
 * exported and erased through the privacy bundle.
 */
#[CoversClass(TilttekReadingQuestsBundle::class)]
final class ReadingQuestsBundleTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        self::bootKernel();
        $entityManager = $this->service('doctrine.orm.entity_manager', EntityManagerInterface::class);
        $schema = new SchemaTool($entityManager)->getSchemaFromMetadata([]);
        self::assertTrue($schema->hasTable(ReadingTables::READINGS));
        self::assertTrue($schema->hasTable(ReadingTables::GOALS));
        self::assertFalse($schema->hasTable(ReadingTables::BOOKS));

        foreach ($schema->toSql($entityManager->getConnection()->getDatabasePlatform()) as $sql) {
            $entityManager->getConnection()->executeStatement($sql);
        }
    }

    public function testABookReadAGoalReachedAndAReaderErased(): void
    {
        $tracker = $this->service(ReadingTracker::class, ReadingTracker::class);
        $goals = $this->service(ReaderGoals::class, ReaderGoals::class);
        $year = (int) $this->service('clock', ClockInterface::class)->now()->format('Y');
        $document = new Document('core-rules', [new Block('b0', str_repeat('a', 100)), new Block('b1', str_repeat('b', 100))]);

        $goals->setBooks('member:8', $year, 2);
        self::assertSame(100, $tracker->record('member:8', $document, $document->positionAt('b1'), 1)->gained);
        self::assertSame(100, $tracker->record('member:8', $document, $document->positionAt('b1', 100), 1)->gained);
        $tracker->readAgain('member:8', 'core-rules');
        $tracker->record('member:8', $document, $document->positionAt('b1', 100), 2);

        self::assertSame(['ReadingStarted', 'ReadingCompleted', 'ReadingStarted', 'ReadingCompleted'], $this->service('app.heard', HeardEvents::class)->heard);
        self::assertSame(2, $tracker->current('member:8', 'core-rules')->reading);
        self::assertTrue($goals->progress('member:8', $year)?->isReached());
        self::assertSame('book.finished', ReadingSteps::finish('dnd', 1, ['system' => 'dnd5e'])->scope->patterns[0]);

        $export = $this->service(SubjectExport::class, SubjectExport::class)->export(DataSubject::fromString('8'));
        $json = json_encode($export, \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('"furthest_percent":100', $json);
        self::assertStringContainsString('"target":2', $json);

        $this->service(SubjectErasure::class, SubjectErasure::class)->erase(DataSubject::fromString('8'));

        self::assertSame(1, $tracker->current('member:8', 'core-rules')->reading);
        self::assertFalse($tracker->current('member:8', 'core-rules')->progress->isStarted());
        self::assertNull($goals->goal('member:8', $year));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $id, string $class): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
