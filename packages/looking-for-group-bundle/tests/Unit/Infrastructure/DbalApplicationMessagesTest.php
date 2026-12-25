<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use Phil\Listings\ResponseId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\StoredRows;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\LookingForGroupDatabase;

#[CoversClass(DbalApplicationMessages::class)]
#[UsesClass(LookingForGroupTables::class)]
#[UsesClass(StoredRows::class)]
#[UsesClass(StoredRowUnreadable::class)]
final class DbalApplicationMessagesTest extends TestCase
{
    public function testAMessageIsKeptByItsResponse(): void
    {
        $connection = LookingForGroupDatabase::connect();
        $store = new DbalApplicationMessages($connection);

        $store->save(ResponseId::of('R-1'), ApplicationMessage::of('Je joue depuis dix ans, surtout du Fate.'));

        self::assertEquals(ApplicationMessage::of('Je joue depuis dix ans, surtout du Fate.'), $store->get(ResponseId::of('R-1')));
        self::assertNull($store->get(ResponseId::of('R-2')));
        self::assertNull($store->get(ResponseId::of('r-1')), 'Keys compare byte by byte.');
    }

    public function testASecondSaveReplacesTheMessage(): void
    {
        $connection = LookingForGroupDatabase::connect('app_lfg_');
        $store = new DbalApplicationMessages($connection, 'app_lfg_');
        $store->save(ResponseId::of('R-1'), ApplicationMessage::of('First words.'));

        $store->save(ResponseId::of('R-1'), ApplicationMessage::of('Second thoughts.'));

        self::assertSame(1, $connection->inserts);
        self::assertSame('Second thoughts.', $store->get(ResponseId::of('R-1'))?->text);
        self::assertSame([['response' => 'R-1', 'message' => 'Second thoughts.']], $connection->fetchAllAssociative('SELECT response, message FROM app_lfg_application_message'));
    }

    public function testAMessageTheBundleDidNotWriteIsRefused(): void
    {
        $connection = LookingForGroupDatabase::connect();
        $connection->insert('tilttek_lfg_application_message', ['response' => 'R-1', 'message' => '   ']);

        try {
            new DbalApplicationMessages($connection)->get(ResponseId::of('R-1'));
            self::fail('A blank message was read.');
        } catch (StoredRowUnreadable $storedRowUnreadable) {
            self::assertSame('The column "message" of a row of "tilttek_lfg_application_message" holds a value looking-for-group does not write.', $storedRowUnreadable->getMessage());
            self::assertInstanceOf(InvalidPost::class, $storedRowUnreadable->getPrevious());
        }
    }
}
