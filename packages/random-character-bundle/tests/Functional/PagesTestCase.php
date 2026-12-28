<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Tilttek\RandomCharacterBundle\Tests\Functional\App\TestKernel;

/**
 * An application that rolls characters of the lanterns.
 */
abstract class PagesTestCase extends WebTestCase
{
    protected const string WANDERER = '/random/lanterns.wanderer';

    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /**
     * @param array<array-key, mixed> $options
     */
    #[Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        /** @var array{environment?: string, bundle?: array<string, mixed>} $options */
        return new TestKernel($options['environment'] ?? 'test', true, $options['bundle'] ?? []);
    }

    /**
     * @param array<string, mixed> $bundle the configuration of the bundle
     */
    protected function browser(array $bundle = [], string $environment = 'test'): KernelBrowser
    {
        $client = self::createClient(['bundle' => $bundle, 'environment' => $environment]);
        $client->disableReboot();

        return $client;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
