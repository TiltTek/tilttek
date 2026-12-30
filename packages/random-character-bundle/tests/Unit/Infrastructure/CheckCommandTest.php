<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Tilttek\Generator\Exception\UnknownGenerator;
use Tilttek\Generator\Generator;
use Tilttek\RandomCharacter\CharacterRoller;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\Exception\RulesNotLoaded;
use Tilttek\RandomCharacterBundle\Infrastructure\Console\CheckCommand;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\RuleFiles;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;

#[CoversClass(CheckCommand::class)]
#[UsesClass(RuleFiles::class)]
#[UsesClass(RulesNotLoaded::class)]
final class CheckCommandTest extends TestCase
{
    private string $directory;

    #[Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/tilttek-random-character-command-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->directory);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function unreadable(): iterable
    {
        yield 'text that is not YAML' => ['a.yaml', '[', '* The document is not valid YAML: '];
        yield 'text that is not JSON' => ['a.json', '{', '* The document is not valid JSON: '];
        yield 'a list' => ['a.json', '[1]', '* A mapping of names to values is expected.'];
        yield 'a wrong roll' => ['a.json', self::document(1, 'dice'), '* rules[0].fields[0]: '];
    }

    #[DataProvider('unreadable')]
    public function testADocumentThatCannotBeReadSaysItsPlaceAndNotOnlyItsCause(string $name, string $text, string $problem): void
    {
        file_put_contents($this->directory.'/'.$name, $text);
        [$status, $output] = $this->check();

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString($problem, $output);
        self::assertStringContainsString('Problems found: 1.', $output);
    }

    public function testTheMostRulesTheApplicationReadsAreFine(): void
    {
        file_put_contents($this->directory.'/a.json', self::document(RulesCatalogue::MAX_RULES));
        [$status, $output] = $this->check();

        self::assertSame(Command::SUCCESS, $status);
        self::assertStringContainsString('Creation rules that can be rolled: 1000.', $output);
    }

    public function testMoreRulesThanTheApplicationReadsAreAProblem(): void
    {
        file_put_contents($this->directory.'/a.json', self::document(RulesCatalogue::MAX_RULES));
        file_put_contents($this->directory.'/b.json', self::document(1, prefix: 'more'));
        [$status, $output] = $this->check();

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('The documents hold 1001 creation rules together, and the application reads at most 1000.', $output);
        self::assertStringContainsString('Problems found: 1.', $output);
    }

    public function testGeneratorsThatCannotBeUsedAreAProblem(): void
    {
        file_put_contents($this->directory.'/a.json', '{"format": "tilttek-random-character/1", "system": "lanterns", "rules": [{"key": "a", "fields": [{"key": "name", "generator": "names"}]}]}');
        // As the lazy service of generator-bundle: its catalog is read, and refused, at its first use.
        $broken = new ReflectionClass(Generator::class)->newLazyProxy(static fn (): Generator => throw UnknownGenerator::named('lost'));
        [$status, $output] = $this->check($broken);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('a: The generators cannot be used, as tilttek:generator:validate tells: '.UnknownGenerator::named('lost')->getMessage(), $output);
    }

    public function testTheProblemsOfEveryFileAreListedUnderItsName(): void
    {
        $rules = static fn (string ...$keys): string => json_encode(['format' => 'tilttek-random-character/1', 'system' => 'moon', 'rules' => array_map(static fn (string $key): array => ['key' => $key, 'fields' => [['key' => 'age', 'roll' => '1d6']]], $keys)], \JSON_THROW_ON_ERROR);
        file_put_contents($this->directory.'/first.json', $rules('a', 'b'));
        file_put_contents($this->directory.'/second.json', $rules('c'));
        [, $output] = $this->check();

        // The console breaks the long path of a title at the width of the terminal.
        self::assertMatchesRegularExpression('/first\.json -+ \* a: The system "moon" is unknown\. \* b: The system "moon" is unknown\. .*second\.json -+ \* c: The system "moon" is unknown\./', $output);
        self::assertStringContainsString('Problems found: 3.', $output);
    }

    private static function document(int $count, string $roll = '1d6', string $prefix = 'rules'): string
    {
        $rules = array_map(static fn (int $number): array => ['key' => $prefix.'-'.$number, 'fields' => [['key' => 'age', 'roll' => $roll]]], range(1, $count));

        return json_encode(['format' => 'tilttek-random-character/1', 'system' => 'lanterns', 'rules' => $rules], \JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{int, string} the exit code, and the text without the breaks of the lines
     */
    private function check(?Generator $generator = null): array
    {
        $systems = new Systems(new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), new Provenance('Test', Licence::Owned)));
        $check = new CheckCommand(new RuleFiles([$this->directory], '/nowhere'), new CharacterRoller($systems, $generator));
        $tester = new CommandTester(new Command('check')->setCode($check(...)));
        $tester->execute([]);

        return [$tester->getStatusCode(), (string) preg_replace('/\s+/', ' ', $tester->getDisplay())];
    }
}
