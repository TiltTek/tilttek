<?php

declare(strict_types=1);

namespace Tilttek\GeneratorBundle\Tests\Unit\Infrastructure;

use ArrayObject;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\Config\Resource\ResourceInterface;
use Tilttek\Dice\Custom\CustomDice;
use Tilttek\Dice\Custom\DieDefinition;
use Tilttek\Dice\Custom\Face;
use Tilttek\Dice\DiceRoller;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Exception\InvalidCatalog;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Grammar\Grammars;
use Tilttek\Generator\Limits;
use Tilttek\Generator\Loading\Reader;
use Tilttek\GeneratorBundle\Infrastructure\Catalog\CachedCatalog;
use Tilttek\GeneratorBundle\Infrastructure\Catalog\CatalogFile;
use Tilttek\GeneratorBundle\Infrastructure\Catalog\FileChanges;
use Tilttek\GeneratorBundle\Infrastructure\Catalog\GeneratorFactory;
use Tilttek\GeneratorBundle\Infrastructure\Catalog\GeneratorWarmer;
use Tilttek\GeneratorBundle\Infrastructure\DependencyInjection\GeneratorServices;
use Tilttek\GeneratorBundle\Tests\Fixture\Files;

#[CoversClass(CachedCatalog::class)]
#[CoversClass(CatalogFile::class)]
#[CoversClass(GeneratorWarmer::class)]
#[CoversClass(FileChanges::class)]
#[CoversClass(GeneratorFactory::class)]
final class CachedCatalogTest extends TestCase
{
    private string $directory;

    #[Override]
    protected function setUp(): void
    {
        $this->directory = Files::directory();
    }

    #[Override]
    protected function tearDown(): void
    {
        Files::remove($this->directory);
    }

    public function testTheCatalogIsReadOnceAndKeptInTheCache(): void
    {
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false);

        self::assertSame(['name.syllable'], array_keys($catalog->catalog()->lists()));
        self::assertFileExists($this->directory.'/cache/catalog.data');

        file_put_contents($this->directory.'/generators/more.yaml', "lists:\n  more: [x]\n");
        self::assertSame(['name.syllable'], array_keys($catalog->catalog()->lists()));
        self::assertSame(['more', 'name.syllable'], array_keys($catalog->fresh()->lists()));
    }

    public function testADocumentRefusedIsNotWrittenInTheCache(): void
    {
        $catalog = GeneratorServices::catalog([$this->directory.'/generators'], $this->directory, $this->directory.'/cache/catalog.data', false, limits: new Limits(fileBytes: 10));

        try {
            $catalog->catalog();
            self::fail('A file past the limit was read.');
        } catch (InvalidDefinition $invalidDefinition) {
            self::assertStringEndsWith('/names.yaml: the file takes more than 10 bytes', $invalidDefinition->getMessage());
        }

        self::assertFileDoesNotExist($this->directory.'/cache/catalog.data');
    }

    public function testInDebugTheCacheFollowsTheFiles(): void
    {
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', true);
        self::assertSame(['name.syllable'], array_keys($catalog->catalog()->lists()));

        file_put_contents($this->directory.'/generators/more.yml', "lists:\n  more: [x]\n");
        touch($this->directory.'/generators/more.yml', time() + 10);
        touch($this->directory.'/generators', time() + 10);
        self::assertSame(['more', 'name.syllable'], array_keys($catalog->catalog()->lists()));

        $file = new CachedCatalog([$this->directory.'/generators/names.yaml'], $this->directory.'/cache/file.data', true);
        self::assertSame(['name.syllable'], array_keys($file->catalog()->lists()));
        file_put_contents($this->directory.'/generators/names.yaml', "lists:\n  other: [x]\n");
        touch($this->directory.'/generators/names.yaml', time() + 20);
        self::assertSame(['other'], array_keys($file->catalog()->lists()));
    }

    public function testInDebugAFileChangedInTheSecondOfTheCacheIsSeen(): void
    {
        touch($this->directory.'/generators/names.yaml', time() - 10);
        touch($this->directory.'/generators', time() - 10);
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', true);

        self::assertSame(['name.syllable'], array_keys($catalog->catalog()->lists()));
        $written = (int) filemtime($this->directory.'/cache/catalog.data');
        self::assertSame(['name.syllable'], array_keys($catalog->catalog()->lists()));

        // The cache keeps the second it was written in: a checker that remembers its answer by second would miss this.
        file_put_contents($this->directory.'/generators/more.yaml', "lists:\n  more: [x]\n");
        touch($this->directory.'/cache/catalog.data', $written);

        self::assertSame(['more', 'name.syllable'], array_keys($catalog->catalog()->lists()));
    }

    public function testTheFilesOfTheCatalogAreAskedEachTime(): void
    {
        $changes = new FileChanges();
        $file = new FileResource(__FILE__);
        $other = new class implements ResourceInterface {
            #[Override]
            public function __toString(): string
            {
                return 'other';
            }
        };

        self::assertTrue($changes->supports($file));
        self::assertFalse($changes->supports($other));
        self::assertFalse($changes->isFresh($other, time() + 10));
        self::assertTrue($changes->isFresh($file, time() + 10));
        self::assertFalse($changes->isFresh($file, (int) filemtime(__FILE__) - 1));
        self::assertTrue($changes->isFresh($file, time() + 10));
    }

    public function testACacheThatIsNotACatalogIsWrittenAgain(): void
    {
        mkdir($this->directory.'/cache');
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false);

        foreach (['', "<?php return 'nothing';\n", "{}\n", "\"text\"\n"] as $contents) {
            file_put_contents($this->directory.'/cache/catalog.data', $contents);
            self::assertSame(['name.syllable'], array_keys($catalog->catalog()->lists()));
        }
    }

    public function testAnotherVersionWritesTheCacheAgain(): void
    {
        $catalog = fn (string $version): CachedCatalog => new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false, version: $version);
        $catalog('one')->catalog();
        file_put_contents($this->directory.'/generators/more.yaml', "lists:\n  more: [x]\n");

        self::assertFalse($catalog('one')->catalog()->hasList('more'));
        self::assertTrue($catalog('two')->catalog()->hasList('more'));
    }

    public function testTheCacheIsWrittenAgainWhenAsked(): void
    {
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false);
        $catalog->catalog();
        file_put_contents($this->directory.'/generators/more.yaml', "lists:\n  more: [x]\n");

        self::assertTrue($catalog->catalog(refresh: true)->hasList('more'));
        self::assertTrue($catalog->catalog()->hasList('more'));
    }

    public function testTheWholeCatalogIsCheckedOnce(): void
    {
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', true);
        $checked = new ArrayObject();
        $check = static function (Catalog $whole) use ($checked): void {
            $checked->append([array_keys($whole->lists()), array_keys($whole->generators())]);
        };
        $all = [['name.syllable'], ['name.short', 'inn', 'broken']];

        // Written without a check first, by an application that reads the catalog alone.
        $catalog->catalog();
        $catalog->catalog($check);
        self::assertSame([$all], $checked->getArrayCopy());
        $catalog->catalog($check);
        $catalog->catalog();
        $catalog->catalog($check);
        self::assertSame([$all], $checked->getArrayCopy());

        file_put_contents($this->directory.'/generators/names.yaml', "lists:\n  other: [x]\n");
        touch($this->directory.'/generators/names.yaml', time() + 20);
        $catalog->catalog($check);
        self::assertSame([$all, [['other'], []]], $checked->getArrayCopy());
    }

    public function testACatalogThatIsNotValidIsRefusedEachTimeWithEveryProblem(): void
    {
        file_put_contents($this->directory.'/generators/bad.yaml', "generators:\n  bad:\n    templates: \"{{ pick('nope') }}{{ generate('none') }}\"\n");
        $factory = $this->factory();

        foreach ([$factory->generator(...), $factory->generator(...), $factory->warmUp(...), new GeneratorWarmer($factory)->warmUp(...)] as $build) {
            try {
                $build($this->directory);
                self::fail('A catalog that is not valid was built.');
            } catch (InvalidCatalog $invalidCatalog) {
                self::assertSame(['bad:template:0: the list "nope" does not exist', 'bad:template:0: the generator "none" does not exist'], array_map(strval(...), $invalidCatalog->problems()));
            }
        }

        file_put_contents($this->directory.'/generators/bad.yaml', "generator: bad\ntemplates: good\n");
        $factory->warmUp();
        self::assertSame('good', $factory->generator()->draw('bad')->first());
    }

    public function testTwoListsOfTheSameNameAreRefusedBeforeTheCacheIsWritten(): void
    {
        file_put_contents($this->directory.'/generators/twice.yaml', "lists:\n  name.syllable: [x]\n");

        try {
            $this->factory()->generator();
            self::fail('Two lists had the same name.');
        } catch (InvalidDefinition $invalidDefinition) {
            self::assertSame('name.syllable: two lists have this name', $invalidDefinition->getMessage());
        }

        self::assertFileDoesNotExist($this->directory.'/cache/catalog.data');
    }

    public function testTheWarmUpReadsTheFilesAgainAndCompilesEveryTemplate(): void
    {
        $text = bin2hex(random_bytes(8));
        $factory = $this->factory();
        $warmer = new GeneratorWarmer($factory);
        self::assertTrue($warmer->isOptional());
        self::assertNotSame('', $this->first($factory->generator(), 'name.short'));

        file_put_contents($this->directory.'/generators/once.yaml', "generator: once\ntemplates: ['".$text."', '".$text."!']\n");
        $before = \count($this->compiled());
        self::assertSame([], $warmer->warmUp($this->directory));
        self::assertCount($before + 2, $this->compiled());
        self::assertStringStartsWith($text, $this->first($factory->generator(), 'once'));
    }

    public function testTheFileGivesEachListAndGeneratorAlone(): void
    {
        file_put_contents($this->directory.'/generators/more.yaml', "lists:\n  '12': [\"l'été\", '\\\\', \"?>\"]\n  0: [zero]\n  chain: { entries: [aelis], markov: true, source: S }\ngenerators:\n  '7': { templates: x, locale: fr }\n");
        new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false, version: 'v')->catalog(static fn (): null => null);
        $whole = new CachedCatalog([$this->directory.'/generators'], 'x', false)->fresh();
        $file = CatalogFile::open($this->directory.'/cache/catalog.data', 'v', new Reader());

        self::assertNull(CatalogFile::open($this->directory.'/cache/catalog.data', 'w', new Reader()));
        self::assertNull(CatalogFile::open($this->directory.'/cache/nothing.data', 'v', new Reader()));
        self::assertInstanceOf(CatalogFile::class, $file);
        self::assertTrue($file->checked);
        self::assertEquals($whole, $file->all());
        self::assertSame($file->all(), $file->all());

        // The file is replaced and gone: the process that opened it still reads what it opened.
        unlink($this->directory.'/cache/catalog.data');

        foreach ($whole->lists() as $list) {
            self::assertTrue($file->hasList($list->name));
            self::assertEquals($list, $file->list($list->name));
        }

        foreach ($whole->generators() as $generator) {
            self::assertTrue($file->hasGenerator($generator->name));
            self::assertEquals($generator, $file->generator($generator->name));
        }

        self::assertFalse($file->hasList('inn'));
        self::assertNull($file->list('inn'));
        self::assertFalse($file->hasGenerator('name.syllable'));
        self::assertNull($file->generator('name.syllable'));
    }

    public function testAListAndAGeneratorAreReadWithoutTheOther(): void
    {
        $path = $this->directory.'/alone.data';

        file_put_contents($path, CatalogFile::contents(['lists' => [], 'generators' => ['g' => ['generator' => 'g', 'templates' => 'x']]], ''));
        self::assertSame([], $this->open($path)->all()->lists());

        file_put_contents($path, CatalogFile::contents(['lists' => ['l' => ['list' => 'l', 'entries' => ['a']]], 'generators' => []], ''));
        self::assertSame([], $this->open($path)->all()->generators());

        file_put_contents($path, '');
        self::assertNull(CatalogFile::open($path, '', new Reader()));
    }

    public function testAPartOfTheCacheThatIsNotValidIsNamed(): void
    {
        $path = $this->directory.'/invalid.data';
        file_put_contents($path, CatalogFile::contents(['lists' => ['l' => ['list' => 'l', 'entries' => 'a']], 'generators' => []], ''));

        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessageMatches('/^lists > l\\b/');
        $this->open($path)->all();
    }

    public function testACatalogCheckedIsNotCheckedAgain(): void
    {
        $path = $this->directory.'/cache/catalog.data';
        mkdir(\dirname($path));
        // A list that does not exist, which a check would refuse.
        file_put_contents($path, CatalogFile::contents(['lists' => [], 'generators' => ['g' => ['generator' => 'g', 'templates' => ["{{ pick('nope') }}"]], 'ok' => ['generator' => 'ok', 'templates' => ['fine']]]], ''));
        $checked = $this->open($path)->checkedContents();
        file_put_contents($path, $checked);

        self::assertSame('fine', $this->first($this->factory()->generator(), 'ok'));
    }

    public function testACacheThatCannotBeReadBackIsSaid(): void
    {
        mkdir($this->directory.'/cache');
        $umask = umask(0o400);

        try {
            new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false)->catalog();
            self::fail('A file without the right to read it was read.');
        } catch (RuntimeException $runtimeException) {
            self::assertStringEndsWith('/cache/catalog.data".', $runtimeException->getMessage());
        } finally {
            umask($umask);
        }
    }

    private function open(string $path): CatalogFile
    {
        $file = CatalogFile::open($path, '', new Reader());
        self::assertInstanceOf(CatalogFile::class, $file);

        return $file;
    }

    private function factory(): GeneratorFactory
    {
        return new GeneratorFactory(new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false), new Limits(), 'en', new Grammars(), null, $this->directory.'/twig');
    }

    private function first(Generator $generator, string $name): string
    {
        $first = $generator->draw($name)->first();
        self::assertIsString($first);

        return $first;
    }

    /**
     * @return list<string> the templates Twig compiled
     */
    private function compiled(): array
    {
        $files = glob($this->directory.'/twig/*/*.php');

        return false === $files ? [] : $files;
    }

    public function testTheFirstDirectoryReceivesNewGenerators(): void
    {
        self::assertSame($this->directory.'/generators', new CachedCatalog([$this->directory.'/generators/names.yaml', $this->directory.'/generators'], 'x', false)->directory());
        self::assertNull(new CachedCatalog([$this->directory.'/generators/names.yaml'], 'x', false)->directory());
    }

    public function testTheFactoryBuildsTheGeneratorOfTheCatalog(): void
    {
        $text = bin2hex(random_bytes(8));
        file_put_contents($this->directory.'/generators/once.yaml', "generator: once\ntemplates: '".$text."'\n");
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false);
        $factory = new GeneratorFactory($catalog, new Limits(), 'fr', new Grammars(), null, $this->directory.'/twig');

        self::assertSame($catalog, $factory->catalog());
        self::assertSame(['name.short', 'inn', 'broken', 'once'], array_keys($factory->generator()->catalog()->generators()));
        self::assertSame($text, $factory->generator()->draw('once')->first());
        self::assertDirectoryExists($this->directory.'/twig');
        self::assertIsString(new GeneratorFactory($catalog, new Limits(), 'en', new Grammars(), new DiceRoller())->build($catalog->fresh())->draw('name.short')->first());
    }

    public function testTheFactoryRollsTheDiceItIsGiven(): void
    {
        file_put_contents($this->directory.'/generators/coin.yaml', "generator: coin\ntemplates: \"{{ roll('2d{coin}') }}\"\n");
        $catalog = new CachedCatalog([$this->directory.'/generators'], $this->directory.'/cache/catalog.data', false);
        $dice = new DiceRoller(customDice: new CustomDice(new DieDefinition('coin', new Face('heads', 'Heads', 1), new Face('tails', 'Tails', 1))));

        self::assertSame('2', new GeneratorFactory($catalog, new Limits(), 'en', new Grammars(), $dice)->generator()->draw('coin')->first());
    }
}
