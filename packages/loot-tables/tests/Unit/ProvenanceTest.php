<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\Provenance;

#[CoversClass(Provenance::class)]
final class ProvenanceTest extends TestCase
{
    public function testAProvenance(): void
    {
        $provenance = new Provenance('CC-BY-4.0', 'Hats of the Realm by Ada', 'https://example.com/hats', '2nd edition');

        self::assertSame('CC-BY-4.0', $provenance->licence);
        self::assertSame('Hats of the Realm by Ada', $provenance->source);
        self::assertSame('https://example.com/hats', $provenance->url);
        self::assertSame('2nd edition', $provenance->version);
    }

    public function testTheLongestValues(): void
    {
        $provenance = new Provenance(str_repeat('é', 100), str_repeat('s', 200), 'https://'.str_repeat('a', 2040), str_repeat('v', 64));

        self::assertSame(2048, \strlen((string) $provenance->url));
        self::assertNull(new Provenance('MIT', 'Ours')->url);
        self::assertNull(new Provenance('MIT', 'Ours')->version);
        self::assertSame('HTTP://example.com', new Provenance('MIT', 'Ours', 'HTTP://example.com')->url);
        self::assertSame('http://e', new Provenance('MIT', 'Ours', 'http://e')->url);
    }

    /**
     * @return iterable<string, array{string, string, ?string, ?string, string}>
     */
    public static function refused(): iterable
    {
        yield 'a blank licence' => [' ', 'Ours', null, null, 'The licence of a table is 1 to 100 characters'];
        yield 'a licence too long' => [str_repeat('l', 101), 'Ours', null, null, 'The licence of a table is 1 to 100 characters'];
        yield 'a blank source' => ['MIT', '', null, null, 'The source of a table is 1 to 200 characters'];
        yield 'a source too long' => ['MIT', str_repeat('s', 201), null, null, 'The source of a table is 1 to 200 characters'];
        yield 'a script URL' => ['MIT', 'Ours', 'javascript:alert(1)', null, 'The URL of the source of a table is an http or https URL'];
        yield 'a data URL' => ['MIT', 'Ours', 'data:text/html,x', null, 'The URL of the source of a table is an http or https URL'];
        yield 'a URL with a space' => ['MIT', 'Ours', 'https://example.com/a b', null, 'The URL of the source of a table is an http or https URL'];
        yield 'a URL that only starts with a web address' => ['MIT', 'Ours', "https://example.com\njavascript:x", null, 'The URL of the source of a table is an http or https URL'];
        yield 'a URL and a line break' => ['MIT', 'Ours', "https://example.com\n", null, 'The URL of the source of a table is an http or https URL'];
        yield 'a URL that only ends like one' => ['MIT', 'Ours', 'x https://example.com', null, 'The URL of the source of a table is an http or https URL'];
        yield 'a URL without a host' => ['MIT', 'Ours', 'https://', null, 'The URL of the source of a table is an http or https URL'];
        yield 'a URL too long' => ['MIT', 'Ours', 'https://'.str_repeat('a', 2041), null, 'The URL of the source of a table is an http or https URL'];
        yield 'a blank version' => ['MIT', 'Ours', null, ' ', 'The version of the source of a table is 1 to 64 characters'];
        yield 'a version too long' => ['MIT', 'Ours', null, str_repeat('v', 65), 'The version of the source of a table is 1 to 64 characters'];
    }

    #[DataProvider('refused')]
    public function testAProvenanceItRefuses(string $licence, string $source, ?string $url, ?string $version, string $message): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Provenance($licence, $source, $url, $version);
    }
}
