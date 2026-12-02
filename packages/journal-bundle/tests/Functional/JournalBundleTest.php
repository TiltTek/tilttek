<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Application\SubjectErasure;
use Phil\PrivacyBundle\Application\SubjectExport;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tilttek\Journal\Block;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Export\MarkdownExport;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Reader;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;
use Tilttek\JournalBundle\Tests\Functional\App\HeardEvents;
use Tilttek\JournalBundle\Tests\Functional\App\TestKernel;
use Tilttek\JournalBundle\TilttekJournalBundle;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

/**
 * The bundle in an application: the journal's tables in the schema the ORM generates, entries drafted, written,
 * published and withdrawn, the events heard by a listener of the application, an export in Markdown, and a member
 * exported and erased through the privacy bundle.
 */
#[CoversClass(TilttekJournalBundle::class)]
final class JournalBundleTest extends KernelTestCase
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
        self::assertTrue($schema->hasTable(JournalTables::ENTRIES));
        self::assertTrue($schema->hasTable(JournalTables::BLOCKS));

        foreach ($schema->toSql($entityManager->getConnection()->getDatabasePlatform()) as $sql) {
            $entityManager->getConnection()->executeStatement($sql);
        }
    }

    public function testEntriesWrittenReadExportedAndAMemberErased(): void
    {
        $journal = $this->service(Journal::class, Journal::class);
        $this->service(Knowledge::class, Knowledge::class)->record('duke-ghoul', 'c1', 'The duke is a ghoul');
        $ana = new Reader('member:8', new KnowledgeSnapshot('c1', false, []));

        $draft = $journal->draft('summary-1', 'c1', Genre::Session, 'member:8', 'The siege', 's1');
        $written = $journal->write('summary-1', $draft->version, [new Block('b1', 'We held [[The Mill]].'), new Block('b2', 'The duke is a ghoul.', secret: 'duke-ghoul')]);
        $published = $journal->publish('summary-1', $written->version, new DateTimeImmutable('2026-12-01T20:00:00Z'));
        $journal->draft('diary-1', 'c1', Genre::Character, 'member:8', 'Mira', 'mira');
        $journal->withdraw('summary-1', $journal->publish('summary-1', $journal->withdraw('summary-1', $published->version)->version, new DateTimeImmutable('2026-12-01T21:00:00Z'))->version);

        self::assertSame(['EntryDrafted', 'EntryChanged', 'EntryPublished', 'EntryDrafted', 'EntryWithdrawn', 'EntryPublished', 'EntryWithdrawn'], $this->service('app.heard', HeardEvents::class)->heard);
        self::assertInstanceOf(DbalJournalStore::class, self::getContainer()->get(JournalStoreInterface::class));
        self::assertSame("<a id=\"entry-summary-1\"></a>\n\n## The siege\n\nWe held [The Mill](/wiki/mill).\n", $this->service(MarkdownExport::class, MarkdownExport::class)->document([$journal->read('summary-1', $ana)]));

        $export = $this->service(SubjectExport::class, SubjectExport::class)->export(DataSubject::fromString('8'));
        self::assertStringContainsString('diary-1', json_encode($export, \JSON_THROW_ON_ERROR));

        $journal->publish('summary-1', $journal->entry('summary-1')->version, new DateTimeImmutable('2026-12-01T22:00:00Z'));
        $this->service(SubjectErasure::class, SubjectErasure::class)->erase(DataSubject::fromString('8'));

        $connection = $this->service('doctrine.dbal.default_connection', Connection::class);
        self::assertSame(['summary-1'], $connection->fetchFirstColumn('SELECT id FROM '.JournalTables::ENTRIES));
        self::assertStringStartsWith('erased:', $journal->entry('summary-1')->author);
        self::assertSame('EntryRemoved', $this->service('app.heard', HeardEvents::class)->heard[8] ?? null);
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
