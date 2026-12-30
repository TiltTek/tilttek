<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubRegistry;
use Tilttek\DiceTowerBundle\Application\TowerTopics;
use Tilttek\DiceTowerBundle\Infrastructure\Http\TowerEntriesController;
use Tilttek\DiceTowerBundle\Infrastructure\Mercure\TowerSubscriptions;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\RecordingTokenFactory;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tables;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

#[CoversClass(TowerEntriesController::class)]
final class TowerEntriesControllerTest extends TestCase
{
    public function testTheEntriesAfterAPositionOrTheLastOnes(): void
    {
        $tower = new Tower();

        foreach (['1d4', '1d6', '1d8', '1d10'] as $expression) {
            $tower->tower->roll(Tower::table(), $expression);
        }

        $controller = new TowerEntriesController($tower->tower, new Tables('table:7'));

        self::assertSame([2, 3, 4], $this->positions($controller(Request::create('/'), 'table:7')->getContent()));
        self::assertSame([2, 3, 4], $this->positions($controller(Request::create('/?after=1'), 'table:7')->getContent()));
        self::assertSame([4], $this->positions($controller(Request::create('/?after=3'), 'table:7')->getContent()));
        self::assertSame([2, 3, 4], $this->positions($controller(Request::create('/?after=-1'), 'table:7')->getContent()));
        self::assertSame([2, 3, 4], $this->positions($controller(Request::create('/?after=x'), 'table:7')->getContent()));
        self::assertSame([1, 2, 3], $this->positions($controller(Request::create('/?after=0'), 'table:7')->getContent()));

        $response = $controller(Request::create('/?after=0'), 'table:7');
        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $body = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertIsArray($body['entries']);
        self::assertIsArray($body['entries'][0]);
        self::assertSame(['position', 'table', 'roll', 'roller', 'rolled_at', 'dropped_at', 'results'], array_keys($body['entries'][0]));
        self::assertSame('table:7', $body['entries'][0]['table']);
        self::assertSame(1, $body['entries'][0]['position']);
        self::assertSame(['entries', 'more', 'hub'], array_keys($body));
        self::assertTrue($body['more']);
        self::assertNull($body['hub']);
    }

    public function testTheAnswerSaysWhetherOtherEntriesFollow(): void
    {
        $tower = new Tower();

        foreach (['1d4', '1d6', '1d8', '1d10'] as $expression) {
            $tower->tower->roll(Tower::table(), $expression);
        }

        $controller = new TowerEntriesController($tower->tower, new Tables('table:7'));

        self::assertStringContainsString('"more":true', (string) $controller(Request::create('/?after=0'), 'table:7')->getContent());
        self::assertStringContainsString('"more":false', (string) $controller(Request::create('/?after=1'), 'table:7')->getContent());
        self::assertStringContainsString('"more":false', (string) $controller(Request::create('/'), 'table:7')->getContent());
    }

    public function testTheAnswerGivesTheSubscriptionToTheCurrentTopic(): void
    {
        $tower = new Tower();
        $tower->tower->renew(Tower::table());

        $tables = new Tables('table:7');
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $request = Request::create('https://play.hub.test/dice-tower/table:7/entries?after=0');
        $requests = new RequestStack([$request]);
        $subscriptions = new TowerSubscriptions($tables, new TowerTopics(drops: $tower->drops), $hub, new Authorization(new HubRegistry($hub), 3600), $requests);

        $response = new TowerEntriesController($tower->tower, $tables, $subscriptions)($request, 'table:7');

        /** @var array{entries: list<mixed>, more: bool, hub: ?string} $body */
        $body = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Adice-tower%3Atable%253A7%2F1', $body['hub']);
        self::assertTrue($request->attributes->has('_mercure_authorization_cookies'));
    }

    public function testAViewerWhoMayNotWatchIsRefused(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        new TowerEntriesController(new Tower()->tower, new Tables('table:7'))(Request::create('/'), 'table:8');
    }

    public function testAnInvalidTableIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessageIs('No such table.');

        new TowerEntriesController(new Tower()->tower, new Tables('table:7'))(Request::create('/'), 'Table');
    }

    public function testTheRouteTakesAReferenceWithoutSlash(): void
    {
        $pattern = '{^'.TowerEntriesController::TABLE.'$}D';

        self::assertSame([1, 1, 0, 0, 0], [preg_match($pattern, 'table:7'), preg_match($pattern, 'game.table:a:b'), preg_match($pattern, 'table:a/b'), preg_match($pattern, 'Table:7'), preg_match($pattern, 'table:')]);
    }

    /**
     * @return list<int>
     */
    private function positions(string|false $content): array
    {
        /** @var array{entries: list<array{position: int}>} $body */
        $body = json_decode((string) $content, true, 512, \JSON_THROW_ON_ERROR);

        return array_column($body['entries'], 'position');
    }
}
