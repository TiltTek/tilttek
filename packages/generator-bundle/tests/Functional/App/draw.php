<?php

declare(strict_types=1);

use Tilttek\Generator\Generator;
use Tilttek\GeneratorBundle\Tests\Functional\App\TestKernel;

/*
 * One request of its own: draws from the generator named, out of debug, and prints how many compiled templates of the
 * generators PHP loaded.
 */
[, $autoload, $name] = array_map(static fn (mixed $argument): string => is_string($argument) ? $argument : '', array_values((array) ($_SERVER['argv'] ?? []))) + ['', '', ''];
require $autoload;

$kernel = new TestKernel('test', false);
$kernel->boot();
$generator = $kernel->getContainer()->get(Generator::class);
assert($generator instanceof Generator);
$generator->draw($name);

echo count(array_filter(get_included_files(), static fn (string $file): bool => str_contains($file, '/tilttek_generator/twig/')));
