<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

#[CoversNothing]
final class CheckCommandTest extends PagesTestCase
{
    private string $directory;

    #[Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/tilttek-random-character-check-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->directory);
        parent::tearDown();
    }

    public function testTheRulesOfTheApplicationAreFine(): void
    {
        [$status, $text] = $this->check([]);

        self::assertSame(0, $status);
        self::assertStringContainsString('Creation rules that can be rolled: 2.', $text);
    }

    public function testEveryFileSaysItsProblems(): void
    {
        $this->write('a.yaml', "format: tilttek-random-character/1\nsystem: lanterns\nrules:\n  - { key: a, stats: { method: each, roll: 1d6, attributes: [glow] }, fields: [{ key: name, generator: nowhere }] }\n  - { key: b, system: moon, stats: { method: each, roll: 1d6, attributes: [grit] } }\n");
        $this->write('b.yml', "format: tilttek-random-character/2\n");
        $this->write('c.json', '{"format": "tilttek-random-character/1", "system": "lanterns", "rules": [{"key": "a", "stats": {"method": "each", "roll": "1d6", "attributes": ["grit"]}}]}');
        $this->write('d.yaml', '[');
        $this->write('notes.txt', 'not a document');

        [$status, $text] = $this->check([$this->directory]);

        self::assertSame(1, $status);
        self::assertStringContainsString('a: The attribute "glow" is not one of the system "lanterns".', $text);
        self::assertStringContainsString('a: The field "name" draws from the generator "nowhere", which is unknown.', $text);
        self::assertStringContainsString('b: The system "moon" is unknown.', $text);
        self::assertStringContainsString('format: the document must name the format "tilttek-random-character/1".', $text);
        self::assertStringContainsString('a: These rules are already in', $text);
        self::assertStringContainsString('The document is not valid YAML', $text);
        self::assertStringContainsString('Problems found: 6.', $text);
        self::assertStringNotContainsString('notes.txt', $text);
    }

    public function testAPathThatDoesNotExistIsAProblem(): void
    {
        [$status, $text] = $this->check([$this->directory.'/nowhere']);

        self::assertSame(1, $status);
        self::assertStringContainsString('there is no such file or directory.', $text);
    }

    public function testNoRulesAreNoProblem(): void
    {
        [$status, $text] = $this->check([$this->directory]);

        self::assertSame(0, $status);
        self::assertStringContainsString('There are no creation rules to check.', $text);
    }

    private function write(string $name, string $text): void
    {
        file_put_contents($this->directory.'/'.$name, $text);
    }

    /**
     * @param list<string> $rules
     *
     * @return array{int, string} the exit code, and the text without the breaks of the lines
     */
    private function check(array $rules): array
    {
        $kernel = self::bootKernel(['bundle' => [] === $rules ? [] : ['rules' => $rules]]);
        $tester = new CommandTester(new Application($kernel)->find('tilttek:random-character:check'));
        $tester->execute([]);

        return [$tester->getStatusCode(), (string) preg_replace('/\s+/', ' ', $tester->getDisplay())];
    }
}
