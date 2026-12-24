<?php

declare(strict_types=1);

namespace Tilttek\Tests\Data;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * `data/tools/extract.php` run as a script, on files made for the test and a pdftotext that gives what the test asks.
 */
#[CoversNothing]
final class ExtractTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/tilttek-extract-'.sodium_bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->directory);
    }

    #[TestWith(['STDOUT'])]
    #[TestWith(['STDERR'])]
    public function testATextTooLongStopsPdftotext(string $stream): void
    {
        $run = $this->extractPdf(\sprintf('for ($i = 0; $i < 90; ++$i) { fwrite(%s, str_repeat("a", 1_000_000)); } touch(__DIR__."/finished");', $stream));

        self::assertSame([1, "pdftotext failed: it gives more than 64000000 bytes.\n"], [$run->getExitCode(), $run->getErrorOutput()]);
        self::assertFileDoesNotExist($this->directory.'/finished');
    }

    public function testTheErrorOfPdftotextIsSaid(): void
    {
        $run = $this->extractPdf('fwrite(STDERR, "Syntax Error: no pages"); exit(3);');

        self::assertSame([1, "pdftotext failed: Syntax Error: no pages\n"], [$run->getExitCode(), $run->getErrorOutput()]);
    }

    #[TestWith(['"\f"', 2_001])]
    #[TestWith(['"\n"', 1_000_001])]
    public function testATextOfTooManyPagesOrLinesIsRefused(string $separator, int $count): void
    {
        $run = $this->extractPdf(\sprintf('echo str_repeat(%s, %d);', $separator, $count));

        self::assertSame([1, "pdftotext failed: it gives more than 2000 pages or 1000000 lines.\n"], [$run->getExitCode(), $run->getErrorOutput()]);
    }

    public function testATextAtTheBoundsIsRead(): void
    {
        $run = $this->extractPdf('echo str_repeat("\f", 2_000);');

        self::assertSame(1, $run->getExitCode());
        self::assertStringNotContainsString('pdftotext', $run->getErrorOutput());
    }

    public function testAnHtmlFileOfTooManyTagsIsRefusedBeforeItIsParsed(): void
    {
        $run = $this->extractFate(str_repeat('<b>', 500_001), $this->accelerated());

        self::assertSame([1, "An HTML file of the archive has more than 500000 tags.\n"], [$run->getExitCode(), $run->getErrorOutput()]);
    }

    public function testTheTablesOfFateAreReadInTheirOrder(): void
    {
        $run = $this->extractFate($this->core(), $this->accelerated());
        self::assertSame('', $run->getErrorOutput());

        $extract = json_decode((string) file_get_contents($this->directory.'/extract.json'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($extract);
        self::assertSame('This work is based on Fate Core System, by its authors.', $extract['attribution']);
        self::assertIsArray($extract['tables']);
        self::assertSame(['skills', 'approaches', 'ladder'], array_keys($extract['tables']));
        self::assertSame(['key' => 'athletics', 'name' => 'Athletics', 'description' => ['About Athletics.']], array_first((array) $extract['tables']['skills']));
        self::assertSame(['key' => 'sneaky', 'name' => 'Sneaky', 'description' => 'A Sneaky action.'], array_last((array) $extract['tables']['approaches']));
        self::assertSame(['key' => 'legendary', 'name' => 'Legendary', 'description' => '+8'], array_first((array) $extract['tables']['ladder']));
        self::assertSame([18, 6, 11], array_map(\count(...), array_values(array_filter($extract['tables'], is_array(...)))));
    }

    private function extractPdf(string $pdftotext): Process
    {
        file_put_contents($this->directory.'/pdftotext', "#!/usr/bin/env php\n<?php ".$pdftotext);
        chmod($this->directory.'/pdftotext', 0o755);
        touch($this->directory.'/upstream');

        return $this->extract('srd-5.1');
    }

    private function extractFate(string $core, string $accelerated): Process
    {
        $zip = new ZipArchive();
        $zip->open($this->directory.'/upstream', ZipArchive::CREATE);
        $zip->addFromString('CC-BY SRDs/Fate-Core-SRD-CC.html', $core);
        $zip->addFromString('CC-BY SRDs/Fate-Accelerated-SRD-CC.html', $accelerated);
        $zip->close();

        return $this->extract('fate-core');
    }

    private function extract(string $source): Process
    {
        $process = new Process(
            [\PHP_BINARY, '-d', 'memory_limit=1G', \dirname(__DIR__, 2).'/data/tools/extract.php', $source, $this->directory.'/upstream', $this->directory.'/extract.json'],
            env: ['PATH' => $this->directory.':'.\dirname(\PHP_BINARY).':'.getenv('PATH')],
        );
        $process->run();

        return $process;
    }

    private function core(): string
    {
        $html = '<p>This work is based on Fate Core System, by its authors.</p>';

        foreach (['Athletics', 'Burglary', 'Contacts', 'Crafts', 'Deceive', 'Drive', 'Empathy', 'Fight', 'Investigate', 'Lore', 'Notice', 'Physique', 'Provoke', 'Rapport', 'Resources', 'Shoot', 'Stealth', 'Will'] as $skill) {
            $html .= \sprintf('<h3>%1$s</h3><p>About %1$s.</p><p>Overcome: with %1$s.</p>', $skill);
        }

        $html .= '<h2>The Ladder</h2><p>It has steps.</p><table>';

        foreach (['+8' => 'Legendary', '+7' => 'Epic', '+6' => 'Fantastic', '+5' => 'Superb', '+4' => 'Great', '+3' => 'Good', '+2' => 'Fair', '+1' => 'Average', '+0' => 'Mediocre', '-1' => 'Poor', '-2' => 'Terrible'] as $rating => $adjective) {
            $html .= \sprintf('<tr><td>%s</td><td>%s</td></tr>', $rating, $adjective);
        }

        return $html.'</table>';
    }

    private function accelerated(): string
    {
        return implode('', array_map(static fn (string $approach): string => \sprintf('<li>%1$s: A %1$s action.</li>', $approach), ['Careful', 'Clever', 'Flashy', 'Forceful', 'Quick', 'Sneaky']));
    }
}
