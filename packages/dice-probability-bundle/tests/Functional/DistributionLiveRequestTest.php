<?php

declare(strict_types=1);

namespace Tilttek\DiceProbabilityBundle\Tests\Functional;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Tilttek\DiceProbabilityBundle\Infrastructure\Twig\Components\DistributionComponent;
use Tilttek\DiceProbabilityBundle\Tests\Functional\App\TestKernel;
use Twig\Environment;

/**
 * `<twig:TilttekDiceProbability:Distribution>` computed again by the requests the browser sends, through the routes
 * of LiveComponent: answered by the name of the component only, never by its class, by POST only, a malformed request
 * answered 400 and not 500, and never drawn when a 422 is thrown before its action is called.
 */
#[CoversClass(DistributionComponent::class)]
final class DistributionLiveRequestTest extends KernelTestCase
{
    private const string NAME = 'TilttekDiceProbability:Distribution';

    private const array LIVE_HEADERS = ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'];

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }
    }

    public function testTheExpressionTypedIsComputedAgain(): void
    {
        $response = $this->live(self::NAME, $this->props(), ['expression' => '1d4']);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('application/vnd.live-component+html', $response->headers->get('Content-Type'));
        self::assertStringContainsString('<caption data-slot="table-caption" class="isTableCaption">Probabilités de 1d4</caption>', (string) $response->getContent());
        self::assertStringNotContainsString('Probabilités de 3d{coin}', (string) $response->getContent());
        self::assertStringContainsString('data-live-name-value="'.self::NAME.'"', (string) $response->getContent());
    }

    public function testTheClassOfTheComponentIsNoAddress(): void
    {
        $response = $this->live(DistributionComponent::class, $this->props(), ['expression' => '1d4']);

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertStringNotContainsString('Probabilités de 1d4', (string) $response->getContent());
    }

    public function testA422BeforeTheActionDrawsNothing(): void
    {
        // Where a controller attribute or an argument resolver refuses the request, before the action is called.
        $props = $this->props();
        $response = $this->live(self::NAME, $props, ['expression' => '1d4'], refusedBeforeTheAction: true);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertNotSame('application/vnd.live-component+html', $response->headers->get('Content-Type'));
        self::assertStringNotContainsString('Probabilités de 1d4', (string) $response->getContent());
        self::assertStringNotContainsString('data-live-name-value', (string) $response->getContent());
    }

    public function testAMethodOtherThanPostIsRefused(): void
    {
        $props = $this->props();
        $response = $this->send('GET', self::NAME, ['props' => json_encode($props, \JSON_THROW_ON_ERROR), 'updated' => '{"expression":"1d4"}']);

        self::assertSame(Response::HTTP_METHOD_NOT_ALLOWED, $response->getStatusCode());
        self::assertStringNotContainsString('Probabilités de 1d4', (string) $response->getContent());
        self::assertStringNotContainsString('data-live-name-value', (string) $response->getContent());
    }

    #[DataProvider('malformedBodies')]
    public function testAMalformedRequestIsABadRequest(string $data): void
    {
        self::bootKernel();
        $response = $this->send('POST', self::NAME, ['data' => $data]);

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertStringNotContainsString('data-live-name-value', (string) $response->getContent());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedBodies(): iterable
    {
        yield 'not JSON' => ['{"props": '];
        yield 'props that are not a map' => ['{"props": "2d6"}'];
        yield 'updates that are not a map' => ['{"props": {}, "updated": 3}'];
    }

    /**
     * @param array<mixed> $options
     */
    #[Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel('test', true);
    }

    /**
     * The props the page hands the browser, signed, read from the first render.
     *
     * @return array<mixed>
     */
    private function props(): array
    {
        self::bootKernel();
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $html = $twig->render('page.html.twig');
        self::assertSame(1, preg_match('{data-live-props-value="([^"]+)"}', $html, $match));
        $props = json_decode(html_entity_decode($match[1], \ENT_QUOTES), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($props);
        self::assertSame('3d{coin}', $props['expression']);

        return $props;
    }

    /**
     * A request as the live controller of the browser sends it.
     *
     * @param array<mixed>         $props
     * @param array<string, mixed> $updated
     */
    private function live(string $component, array $props, array $updated, bool $refusedBeforeTheAction = false): Response
    {
        $server = self::LIVE_HEADERS;

        if ($refusedBeforeTheAction) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', TestKernel::REFUSE_BEFORE_THE_ACTION))] = '1';
        }

        return $this->send('POST', $component, ['data' => json_encode(['props' => $props, 'updated' => $updated], \JSON_THROW_ON_ERROR)], $server);
    }

    /**
     * @param array<string, string> $parameters
     * @param array<string, string> $server
     */
    private function send(string $method, string $component, array $parameters, array $server = self::LIVE_HEADERS): Response
    {
        $request = Request::create('/_components/'.rawurlencode($component), $method, $parameters, server: $server);

        return self::$kernel?->handle($request) ?? self::fail('No kernel.');
    }
}
