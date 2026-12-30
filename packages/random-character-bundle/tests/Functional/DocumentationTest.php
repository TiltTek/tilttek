<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The files of the README and of the installation page, written as they are in an application that has nothing else.
 */
#[CoversNothing]
final class DocumentationTest extends PagesTestCase
{
    private string $directory;

    #[Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/tilttek-random-character-docs-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->directory);
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function languages(): iterable
    {
        yield 'English' => ['README.md', 'doc/installation.md'];
        yield 'French' => ['README.fr.md', 'doc/fr/installation.md'];
    }

    #[DataProvider('languages')]
    public function testTheFirstCharacterOfTheDocumentationIsRolled(string $readme, string $installation): void
    {
        foreach ([$readme => ['config/characters/lanterns.yaml'], $installation => ['config/systems/lanterns.yaml', 'config/generators/lanterns.yaml']] as $page => $files) {
            foreach ($files as $file) {
                new Filesystem()->dumpFile($this->directory.'/'.$file, $this->example($page, $file));
            }
        }

        // An environment of its own: the containers of two directories may otherwise share their class, and its paths.
        $environment = 'docs'.substr($this->directory, -12);
        $client = $this->browser(['rules' => [$this->directory.'/config/characters']], $environment, $this->directory);
        $client->request('GET', '/random/');
        self::assertResponseIsSuccessful();
        $client->submitForm('Roll a character');
        self::assertResponseStatusCodeSame(303);
        $page = $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertContains($page->filter('h2')->text(), ['Maren', 'Tobin', 'Isla', 'Corin']);
        self::assertSame(['Grit', 'Wits', 'Glow'], $page->filter('tbody th')->each(static fn (Crawler $cell): string => trim($cell->text())));
        self::assertSelectorTextContains('section', 'Lanterns in the Dark — owned');
    }

    /**
     * The block of a page that starts with the name of the file.
     */
    private function example(string $page, string $file): string
    {
        $text = (string) file_get_contents(__DIR__.'/../../'.$page);
        self::assertSame(1, preg_match('~^```yaml\n(# '.preg_quote($file, '~').'\n.*?)^```$~ms', $text, $block), $page.' shows '.$file);

        return $block[1];
    }
}
