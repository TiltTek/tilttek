<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Loading;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Generator\Draw;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Limits;
use Tilttek\Generator\Loading\FileLoader;

#[CoversClass(FileLoader::class)]
final class FileLoaderTest extends TestCase
{
    private const array FILES = ['nested/c.yml', 'a/x.yaml', 'a-b.yaml', 'a.JSON', 'b.yaml', 'notes.txt', 'bad.json', 'bad.yaml', 'long.yaml', 'long.json', 'gone.yaml', 'aliases.yaml'];

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/tilttek-generator-'.bin2hex(random_bytes(4));
        mkdir($this->directory.'/nested', 0o777, true);
        mkdir($this->directory.'/a');
        file_put_contents($this->directory.'/b.yaml', "lists:\n  weapon: [sword]\n");
        // The same key twice: JSON keeps the last one, where YAML would refuse the document.
        file_put_contents($this->directory.'/a.JSON', '{"generators": {"x": {"templates": "x"}}, "generators": {"item": {"templates": "{{ pick(\'weapon\') }}"}}}');
        file_put_contents($this->directory.'/nested/c.yml', "list: tool\nentries: [hammer]\n");
        file_put_contents($this->directory.'/notes.txt', 'not read');
    }

    protected function tearDown(): void
    {
        foreach (self::FILES as $file) {
            @unlink($this->directory.'/'.$file);
        }

        rmdir($this->directory.'/nested');
        rmdir($this->directory.'/a');
        rmdir($this->directory);
    }

    public function testItReadsYamlAndJsonFilesOfADirectoryInOrder(): void
    {
        $loader = new FileLoader();

        self::assertSame([$this->directory.'/a.JSON', $this->directory.'/b.yaml', $this->directory.'/nested/c.yml'], $loader->files([$this->directory]));

        $catalog = $loader->catalog([$this->directory]);
        self::assertSame(['weapon', 'tool'], array_keys($catalog->lists()));
        self::assertSame(['item'], array_keys($catalog->generators()));
    }

    public function testTheFilesAreInTheOrderOfTheirPaths(): void
    {
        file_put_contents($this->directory.'/a/x.yaml', "lists:\n  x: [x]\n");
        file_put_contents($this->directory.'/a-b.yaml', "lists:\n  y: [y]\n");

        self::assertSame(
            [$this->directory.'/a-b.yaml', $this->directory.'/a.JSON', $this->directory.'/a/x.yaml', $this->directory.'/b.yaml', $this->directory.'/nested/c.yml'],
            new FileLoader()->files([$this->directory]),
        );
    }

    public function testItReadsFilesGivenOneByOne(): void
    {
        $loader = new FileLoader();

        self::assertSame([$this->directory.'/notes.txt', $this->directory.'/b.yaml'], $loader->files([$this->directory.'/notes.txt', $this->directory.'/b.yaml']));
        self::assertSame([$this->directory.'/b.yaml' => ['lists' => ['weapon' => ['sword']]]], $loader->read([$this->directory.'/b.yaml']));
    }

    public function testAMissingPathIsAnError(): void
    {
        $this->expectExceptionObject(InvalidDefinition::at($this->directory.'/missing', 'no such file or directory'));

        new FileLoader()->files([$this->directory.'/missing']);
    }

    public function testInvalidJsonIsAnError(): void
    {
        file_put_contents($this->directory.'/bad.json', '{');
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessageIsOrContains($this->directory.'/bad.json: Syntax error');

        new FileLoader()->read([$this->directory.'/bad.json']);
    }

    public function testInvalidYamlIsAnError(): void
    {
        file_put_contents($this->directory.'/bad.yaml', "a: [\n");
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessageIsOrContains($this->directory.'/bad.yaml: ');

        new FileLoader()->read([$this->directory.'/bad.yaml']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function longDocuments(): iterable
    {
        yield 'YAML' => ['long.yaml', "lists: { x: [x] }\n#"];
        yield 'JSON' => ['long.json', '{"lists": {"x": ["x"]}}'];
    }

    #[DataProvider('longDocuments')]
    public function testAFileTooLongIsRefused(string $name, string $document): void
    {
        $file = $this->directory.'/'.$name;
        file_put_contents($file, str_pad($document, 2_097_152));
        self::assertSame([$file => ['lists' => ['x' => ['x']]]], new FileLoader()->read([$file]));

        file_put_contents($file, ' ', \FILE_APPEND);
        $this->expectExceptionObject(InvalidDefinition::at($file, 'the file takes more than 2097152 bytes'));

        new FileLoader()->read([$file]);
    }

    public function testAFileThatCannotBeReadIsAnError(): void
    {
        symlink($this->directory.'/nowhere', $this->directory.'/gone.yaml');

        $this->expectExceptionObject(InvalidDefinition::at($this->directory.'/gone.yaml', 'the file cannot be read'));

        new FileLoader()->read([$this->directory]);
    }

    public function testTheFilesOfALoadingAreCountedTogether(): void
    {
        // Three files in the directory, one more on its own.
        $paths = [$this->directory, $this->directory.'/notes.txt'];
        self::assertCount(4, $this->loader(new Limits(files: 4))->files($paths));

        foreach ([$this->directory.'/notes.txt' => [$paths, 3], $this->directory => [array_reverse($paths), 3]] as $path => [$order, $limit]) {
            try {
                $this->loader(new Limits(files: $limit))->files($order);
                self::fail('Four files were taken.');
            } catch (InvalidDefinition $invalidDefinition) {
                self::assertSame($path.': there are more than 3 files to read', $invalidDefinition->getMessage());
            }
        }
    }

    public function testTheBytesOfALoadingAreCountedTogether(): void
    {
        $paths = [$this->directory.'/b.yaml', $this->directory.'/nested/c.yml'];
        $bytes = (int) filesize($paths[0]) + (int) filesize($paths[1]);
        self::assertCount(2, $this->loader(new Limits(loadBytes: $bytes))->read($paths));

        $this->expectExceptionObject(InvalidDefinition::at($paths[1], \sprintf('the files read together take more than %d bytes', $bytes - 1)));

        $this->loader(new Limits(loadBytes: $bytes - 1))->read($paths);
    }

    public function testTheValuesOfALoadingAreCountedTogether(): void
    {
        // Two arrays and a text, two texts and an array, and a document that is a text.
        file_put_contents($this->directory.'/long.json', '"text"');
        $paths = [$this->directory.'/b.yaml', $this->directory.'/nested/c.yml', $this->directory.'/long.json'];
        self::assertCount(3, $this->loader(new Limits(values: 7))->read($paths));

        foreach ([6 => 2, 5 => 1, 3 => 1, 2 => 0] as $limit => $path) {
            try {
                $this->loader(new Limits(values: $limit))->read($paths);
                self::fail(\sprintf('Seven values were taken under a limit of %d.', $limit));
            } catch (InvalidDefinition $invalidDefinition) {
                self::assertSame(\sprintf('%s: the files read together hold more than %d values', $paths[$path], $limit), $invalidDefinition->getMessage());
            }
        }
    }

    public function testTheAliasesOfADocumentAreCountedUnfolded(): void
    {
        // A hundred lists of twenty thousand entries, written once.
        file_put_contents($this->directory.'/aliases.yaml', 'a: &a ['.str_repeat('x,', 20_000)."x]\nlists: {".implode(', ', array_map(static fn (int $list): string => 'l'.$list.': *a', range(1, 100)))."}\n");

        $this->expectExceptionObject(InvalidDefinition::at($this->directory.'/aliases.yaml', 'the files read together hold more than 1000000 values'));

        new FileLoader()->read([$this->directory.'/aliases.yaml']);
    }

    public function testTheLargestIntegerLiftsALimit(): void
    {
        $paths = [$this->directory.'/b.yaml', $this->directory.'/nested/c.yml'];

        self::assertSame(new FileLoader()->read($paths), $this->loader(new Limits(fileBytes: \PHP_INT_MAX, values: \PHP_INT_MAX))->read($paths));
    }

    private function loader(Limits $limits): FileLoader
    {
        return new FileLoader(limits: $limits);
    }

    public function testTheExamplesOfThePackageLoad(): void
    {
        $catalog = new FileLoader()->catalog([\dirname(__DIR__, 3).'/examples']);

        $names = array_keys($catalog->generators());
        sort($names);
        self::assertSame(['dungeon', 'dungeon.room', 'hexcrawl', 'name.invented', 'name.invented.pair', 'name.syllabic', 'oracle.yes-no', 'tavern', 'tavern.dish', 'tavern.name', 'travel', 'village', 'weather'], $names);

        $generator = new Generator($catalog);

        foreach (array_keys($catalog->generators()) as $name) {
            self::assertNotSame([], $generator->draw($name, new Draw(2, seed: 'example'))->results, $name);
        }

        $weather = $generator->draw('weather', new Draw(state: ['cell' => '19']));
        self::assertContains($weather->state['cell'] ?? null, ['15', '17', '18', '19']);
    }
}
