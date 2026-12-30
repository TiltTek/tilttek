<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\Filesystem\Filesystem;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Exception\InvalidDocument;
use Tilttek\RandomCharacter\Format\RulesReader;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\Exception\RulesNotLoaded;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\CachedRules;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\RuleFiles;

#[CoversClass(CachedRules::class)]
#[CoversClass(RuleFiles::class)]
#[CoversClass(RulesNotLoaded::class)]
final class CachedRulesTest extends TestCase
{
    private string $root;

    #[Override]
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/tilttek-random-character-rules-'.bin2hex(random_bytes(6));
        mkdir($this->root);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testTheRulesAreReadOnceThenKept(): void
    {
        $this->rules('a', '{ 0: 0, 1: 1 }');
        $rules = $this->cached(false);

        self::assertSame(['a'], array_keys($rules->catalogue()->all()));

        $this->rules('b');
        self::assertSame(['a'], array_keys($rules->catalogue()->all()));
        self::assertSame([0, 1], $this->cached(false)->catalogue()->get('a')->stats?->pointBuy?->costs);
    }

    public function testTheRulesOfEveryFileAreKept(): void
    {
        $this->rules('b');
        // PHP makes an integer of the key "1".
        file_put_contents($this->root.'/characters/c.yaml', str_replace('key: b,', 'key: "1",', (string) file_get_contents($this->root.'/characters/b.yaml')));
        $rules = $this->cached(false);

        self::assertCount(2, $rules->catalogue());
        self::assertFileExists($this->root.'/cache/tilttek_random_character/rules.php');
        self::assertSame(['b', '1'], array_map(static fn (CreationRules $creation): string => $creation->key, array_values($rules->catalogue()->all())));
    }

    public function testTheWarmUpWritesTheDirectoryItIsGiven(): void
    {
        $this->rules('a');
        $rules = $this->cached(false);

        self::assertTrue($rules->isOptional());
        self::assertSame([], $rules->warmUp($this->root.'/other'));
        self::assertFileExists($this->root.'/other/tilttek_random_character/rules.php');
        self::assertDirectoryDoesNotExist($this->root.'/cache');
    }

    public function testInDebugTheDefaultDirectoryMayBeMadeLater(): void
    {
        $rules = $this->cached(true);
        self::assertCount(0, $rules->catalogue());

        $this->rules('a');
        // Not in the second of the first reading, which Symfony keeps for a resource.
        touch($this->root.'/cache/tilttek_random_character/rules.php', time() - 10);
        clearstatcache();

        self::assertCount(1, $rules->catalogue());
    }

    public function testAWrongDocumentNamesItsFile(): void
    {
        $this->rules('a');
        file_put_contents($this->root.'/characters/b.yaml', 'format: other');

        $this->expectException(RulesNotLoaded::class);
        $this->expectExceptionMessageIsOrContains($this->root.'/characters/b.yaml: format: the document must name the format');
        $this->cached(false)->catalogue();
    }

    public function testADocumentThatDoesNotDecodeNamesItsFile(): void
    {
        mkdir($this->root.'/characters');
        file_put_contents($this->root.'/characters/b.json', '{');

        $this->expectException(RulesNotLoaded::class);
        $this->expectExceptionMessageIsOrContains($this->root.'/characters/b.json: The document is not valid JSON');
        $this->cached(false)->catalogue();
    }

    public function testInDebugAChangedDocumentIsReadAgain(): void
    {
        $this->rules('a');
        $rules = $this->cached(true);
        self::assertSame(2, $this->highest($rules));

        $this->rules('a', '{ 1: 0, 2: 1, 3: 2 }');
        touch($this->root.'/cache/tilttek_random_character/rules.php', time() - 10);
        clearstatcache();

        self::assertSame(3, $this->highest($rules));
    }

    public function testAWrongDocumentIsNotKept(): void
    {
        $this->rules('a', '{ 1: 0 }');
        $rules = $this->cached(false);

        try {
            $rules->catalogue();
            self::fail('The document is refused.');
        } catch (RulesNotLoaded $rulesNotLoaded) {
            self::assertStringContainsString('rules[0].stats.costs: ', $rulesNotLoaded->getMessage());
        }

        $this->rules('a');
        self::assertCount(1, $rules->catalogue());
    }

    public function testTheDocumentsTogetherHoldTheRulesOfOneCatalogue(): void
    {
        $document = static fn (string $prefix, int $count): array => ['format' => 'tilttek-random-character/1', 'system' => 'lanterns', 'rules' => array_map(
            static fn (int $number): array => ['key' => $prefix.$number, 'fields' => [['key' => 'age', 'roll' => '1d6']]],
            range(1, $count),
        )];
        $files = new RuleFiles(['/rules'], '/nowhere');

        self::assertCount(RulesCatalogue::MAX_RULES, $files->catalogue(['a.json' => $document('a', RulesCatalogue::MAX_RULES - 1), 'b.json' => $document('b', 1)]));

        $this->expectExceptionObject(RulesNotLoaded::at('/rules', 'A catalogue holds at most 1000 creation rules.'));
        $files->catalogue(['a.json' => $document('a', RulesCatalogue::MAX_RULES), 'b.json' => $document('b', 1)]);
    }

    public function testAKeyOfTwoDocumentsIsRefused(): void
    {
        $this->rules('a');
        copy($this->root.'/characters/a.yaml', $this->root.'/characters/b.yaml');

        $this->expectExceptionObject(RulesNotLoaded::at($this->root.'/characters/b.yaml', 'the rules "a" are already those of another document.'));
        $this->cached(false)->catalogue();
    }

    public function testTheFilesAreThoseOfThePathsInTheirOrder(): void
    {
        $this->rules('b');
        $this->rules('a');
        file_put_contents($this->root.'/characters/notes.txt', '');
        $files = new RuleFiles([$this->root.'/characters/b.yaml', $this->root.'/characters'], '/nowhere');

        self::assertSame([$this->root.'/characters/b.yaml', $this->root.'/characters/a.yaml'], $files->files());
        self::assertSame([], new RuleFiles(null, '/nowhere')->files());
    }

    public function testAFileNamedTwiceIsReadOnce(): void
    {
        $this->rules('a');
        $this->rules('b');
        [$a, $b] = [$this->root.'/characters/a.yaml', $this->root.'/characters/b.yaml'];

        self::assertSame([$a, $b], new RuleFiles([$a, $a, $b], '/nowhere')->files());
    }

    public function testInDebugTheFilesAndTheDirectoriesNamedAreWatched(): void
    {
        $this->rules('a');
        [$directory, $file] = [$this->root.'/characters', $this->root.'/characters/a.yaml'];

        self::assertEquals([new DirectoryResource($directory, '/\.(ya?ml|json)$/i'), new FileResource($file)], new RuleFiles([$directory, $file], '/nowhere')->resources());
    }

    public function testAFileOneByteTooLongIsRefused(): void
    {
        $this->rules('a');
        $file = $this->root.'/characters/a.yaml';
        file_put_contents($file, str_pad((string) file_get_contents($file), RulesReader::MAX_BYTES));
        $files = new RuleFiles(null, '/nowhere');
        self::assertArrayHasKey('rules', $files->document($file));

        file_put_contents($file, ' ', \FILE_APPEND);
        $this->expectException(InvalidDocument::class);
        $files->document($file);
    }

    public function testAPathThatDoesNotExistIsRefused(): void
    {
        $this->expectExceptionObject(RulesNotLoaded::at('/nowhere', 'there is no such file or directory.'));

        new RuleFiles(['/nowhere'], $this->root)->files();
    }

    public function testAFileThatCannotBeReadIsRefused(): void
    {
        $this->expectExceptionObject(RulesNotLoaded::at('/nowhere/a.yaml', 'the file cannot be read.'));

        new RuleFiles(null, $this->root)->document('/nowhere/a.yaml');
    }

    private function highest(CachedRules $rules): ?int
    {
        return $rules->catalogue()->get('a')->stats?->pointBuy?->highest;
    }

    private function cached(bool $debug): CachedRules
    {
        return new CachedRules(new RuleFiles(null, $this->root.'/characters'), $this->root.'/cache', $debug);
    }

    private function rules(string $key, string $costs = '{ 1: 0, 2: 1 }'): void
    {
        if (!is_dir($this->root.'/characters')) {
            mkdir($this->root.'/characters');
        }

        file_put_contents($this->root.'/characters/'.$key.'.yaml', "format: tilttek-random-character/1\nsystem: lanterns\nrules:\n  - { key: {$key}, stats: { method: point-buy, budget: 3, attributes: [grit], costs: {$costs} } }\n");
    }
}
