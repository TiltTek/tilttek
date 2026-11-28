<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit;

use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\HomebrewHub\Codec\DraftJson;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Licence;
use Tilttek\TableRules\Exception\InvalidRules;
use Tilttek\TableRules\Rule;

#[CoversClass(DraftJson::class)]
final class DraftJsonTest extends TestCase
{
    public function testADraftWritesAndReadsBack(): void
    {
        $codec = new DraftJson();
        $draft = new Draft(
            'Gritty healing — « lente »',
            [new Rule('rest', 'Rest', "Rests take a week.\nShort rests take a day."), new Rule('potions', 'Potions', 'Half.', 'healing')],
            Licence::AttributionNonCommercialShareAlike,
            ['slow-healing'],
            'srd-5',
            'Slower.',
            'For grim campaigns: https://example.org/grim',
            ['grim'],
        );

        $json = $codec->encode($draft);

        self::assertStringContainsString('"format": "tilttek.homebrew-hub.draft"', $json);
        self::assertStringContainsString('"version": 1', $json);
        self::assertStringContainsString('« lente »', $json);
        self::assertStringContainsString('https://example.org/grim', $json);
        self::assertStringContainsString("\n    \"title\"", $json);
        self::assertEquals($draft, $codec->decode($json));
    }

    public function testTheListsKeepEveryValue(): void
    {
        $draft = new DraftJson()->decode('{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"cc0","tags":["a","b","c"],"variants":["flanking","slow-healing"]}');

        self::assertSame(['a', 'b', 'c'], $draft->tags);
        self::assertSame(['flanking', 'slow-healing'], $draft->variants);
    }

    public function testTheOptionalKeysMayBeLeftOut(): void
    {
        $draft = new DraftJson()->decode('{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"cc0","rules":[{"id":"dice","title":"Dice","text":"Roll."}]}');

        self::assertSame('Dice', $draft->title);
        self::assertSame(Licence::PublicDomain, $draft->licence);
        self::assertNull($draft->summary);
        self::assertNull($draft->system);
        self::assertNull($draft->note);
        self::assertSame([], $draft->tags);
        self::assertSame([], $draft->variants);
        self::assertNull($draft->rules[0]->category);
        self::assertSame([], new DraftJson()->decode('{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"cc0","variants":["flanking"]}')->rules);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidDocuments(): iterable
    {
        $head = '"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"cc0"';

        yield 'not JSON' => ['{', 'A draft document is a JSON object of the draft format.'];
        yield 'too deep' => ['{'.$head.',"rules":[{"id":["x"]}]}', 'A draft document is a JSON object of the draft format.'];
        yield 'a list' => ['["a"]', 'A draft document is a JSON object.'];
        yield 'a string' => ['"a"', 'A draft document is a JSON object.'];
        yield 'an empty object' => ['{}', 'A draft document is of the format tilttek.homebrew-hub.draft, version 1.'];
        yield 'another format' => ['{"format":"other","version":1}', 'A draft document is of the format tilttek.homebrew-hub.draft, version 1.'];
        yield 'another version' => ['{"format":"tilttek.homebrew-hub.draft","version":2}', 'A draft document is of the format tilttek.homebrew-hub.draft, version 1.'];
        yield 'a version as a string' => ['{"format":"tilttek.homebrew-hub.draft","version":"1"}', 'A draft document is of the format tilttek.homebrew-hub.draft, version 1.'];
        yield 'an unknown key' => ['{'.$head.',"extra":1}', 'A draft document holds only the keys format, version, title, summary, tags, licence, system, variants, note, rules.'];
        yield 'an unknown licence' => ['{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"gpl"}', 'The licence of a draft is one the hub knows.'];
        yield 'no licence' => ['{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice"}', 'The licence of a draft is one the hub knows.'];
        yield 'a title not a string' => ['{"format":"tilttek.homebrew-hub.draft","version":1,"title":5,"licence":"cc0"}', 'The title of a draft document is a string.'];
        yield 'no title' => ['{"format":"tilttek.homebrew-hub.draft","version":1,"licence":"cc0","variants":["a"]}', 'The title of a homebrew is empty.'];
        yield 'rules not a list' => ['{'.$head.',"rules":{"a":1}}', 'The rules of a draft document is a list.'];
        yield 'rules a string' => ['{'.$head.',"rules":"a"}', 'The rules of a draft document is a list.'];
        yield 'a rule not an object' => ['{'.$head.',"rules":["a"]}', 'A rule of a draft is a JSON object.'];
        yield 'a rule as a list' => ['{'.$head.',"rules":[["a"]]}', 'A rule of a draft is a JSON object.'];
        yield 'a rule with an unknown key' => ['{'.$head.',"rules":[{"id":"a","x":1}]}', 'A rule of a draft holds only the keys id, title, text, category.'];
        yield 'a rule without text' => ['{'.$head.',"rules":[{"id":"a","title":"A"}]}', 'The text of a rule is empty.'];
        yield 'a rule of a bad identifier' => ['{'.$head.',"rules":[{"id":"1a","title":"A","text":"T"}]}', 'The identifier of a rule is 1 to 128'];
        yield 'a rule text not a string' => ['{'.$head.',"rules":[{"id":"a","title":"A","text":1}]}', 'The text of a draft document is a string.'];
        yield 'variants not strings' => ['{'.$head.',"variants":[1]}', 'The variants of a draft document is a list of strings.'];
        yield 'tags not a list' => ['{'.$head.',"variants":["a"],"tags":"grim"}', 'The tags of a draft document is a list.'];
        yield 'nothing' => ['{'.$head.'}', 'A version holds at least one rule or one variant.'];
    }

    #[DataProvider('invalidDocuments')]
    public function testADocumentOutOfTheFormatIsRefused(string $json, string $message): void
    {
        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains($message);

        new DraftJson()->decode($json);
    }

    public function testTheCauseIsKept(): void
    {
        try {
            new DraftJson()->decode('{');
            self::fail('Broken JSON is refused.');
        } catch (InvalidHomebrew $invalidHomebrew) {
            self::assertInstanceOf(JsonException::class, $invalidHomebrew->getPrevious());
        }

        try {
            new DraftJson()->decode('{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"cc0","rules":[{"id":"1a","title":"A","text":"T"}]}');
            self::fail('A bad rule is refused.');
        } catch (InvalidHomebrew $invalidHomebrew) {
            self::assertInstanceOf(InvalidRules::class, $invalidHomebrew->getPrevious());
        }
    }

    public function testADocumentHasAtMostTheMostBytes(): void
    {
        $padding = str_repeat(' ', DraftJson::MAX_BYTES);
        $json = '{"format":"tilttek.homebrew-hub.draft","version":1,"title":"Dice","licence":"cc0","variants":["a"]}';
        self::assertSame('Dice', new DraftJson()->decode($json.substr($padding, 0, DraftJson::MAX_BYTES - \strlen($json)))->title);

        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains('A draft document is 524288 bytes at most.');

        new DraftJson()->decode($json.substr($padding, 0, DraftJson::MAX_BYTES - \strlen($json)).' ');
    }
}
