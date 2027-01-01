<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Entry;
use Tilttek\Activity\EntryKind;
use Tilttek\Badges\Award;
use Tilttek\Badges\BadgeProjection;
use Tilttek\Badges\Badges;
use Tilttek\Badges\Contract\ClaimStore;
use Tilttek\Badges\Contract\Holders;
use Tilttek\Badges\Contract\Team;
use Tilttek\Badges\Contract\Wallet;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryHolders;
use Tilttek\BadgesBundle\Infrastructure\DependencyInjection\RequiredServicesPass;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Clock;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Crew;
use Tilttek\BadgesBundle\TilttekBadgesBundle;

#[CoversClass(RequiredServicesPass::class)]
#[CoversClass(TilttekBadgesBundle::class)]
final class RequiredServicesTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, string, class-string}>
     */
    public static function settings(): iterable
    {
        yield 'a limit' => [['limit' => 2], 'limit', Holders::class];
        yield 'a price' => [['price' => ['amount' => 50]], 'price', Wallet::class];
        yield 'requests' => [['requestable' => true], 'requestable', ClaimStore::class];
        yield 'nominations' => [['nominable' => true], 'nominable', ClaimStore::class];
    }

    /**
     * @param array<string, mixed> $setting
     * @param class-string         $service
     */
    #[DataProvider('settings')]
    public function testASettingWithoutTheServiceItNeedsIsRefused(array $setting, string $name, string $service): void
    {
        $this->expectExceptionObject(new InvalidConfigurationException(\sprintf('The badge "founder" sets "%s", which needs the service %s: register it, or remove the setting.', $name, $service)));
        $this->container(['plain' => ['criterion' => ['manual' => true]], 'founder' => [...$setting, 'criterion' => ['manual' => true]]])->compile(true);
    }

    /**
     * @param array<string, mixed> $setting
     * @param class-string         $service
     */
    #[DataProvider('settings')]
    public function testASettingIsAcceptedWithTheServiceItNeeds(array $setting, string $name, string $service): void
    {
        $container = $this->container(['founder' => [...$setting, 'criterion' => ['manual' => true]]]);
        $container->register($service)->setSynthetic(true);
        $container->compile(true);

        self::assertTrue($container->has(Badges::class), $name);
    }

    public function testADraftNeedsNoTeam(): void
    {
        $container = $this->container(['trial' => ['draft' => true, 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 1]]]]);
        $container->compile(true);

        self::assertSame([], $this->earned($container, '1'));
    }

    public function testADraftIsEarnedByTheTeam(): void
    {
        $container = $this->container(['trial' => ['draft' => true, 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 1]]]]);
        $container->register(Team::class, Crew::class)->setArguments(['member:1']);
        $container->compile(true);

        self::assertSame(['trial'], $this->earned($container, '1'));
        self::assertSame([], $this->earned($container, '2'));
    }

    public function testALimitedBadgeGoesToItsFirstMembers(): void
    {
        $container = $this->container(['founder' => ['limit' => 2, 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 1]]]]);
        $container->register(Holders::class, InMemoryHolders::class)->setArguments([new Reference(InMemoryAwardStore::class)]);
        $container->compile(true);

        self::assertSame([['founder'], ['founder'], []], [$this->earned($container, '1'), $this->earned($container, '2'), $this->earned($container, '3')]);
    }

    /**
     * @return list<string>
     */
    private function earned(ContainerBuilder $container, string $member): array
    {
        $at = new DateTimeImmutable('2026-11-05 20:00:00 UTC');
        $projection = $container->get(BadgeProjection::class);
        self::assertInstanceOf(BadgeProjection::class, $projection);
        $projection->apply(new Entry((int) $member, EntryKind::Recorded, Activity::of('c'.$member, 'member:'.$member, 'news.commented', $at), $at));
        $badges = $container->get(Badges::class);
        self::assertInstanceOf(Badges::class, $badges);

        return array_map(static fn (Award $award): string => $award->badge, $badges->awards(ResourceReference::of('member', $member)));
    }

    /**
     * @param array<string, array<string, mixed>> $badges
     */
    private function container(array $badges): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register('clock', Clock::class);
        $container->register(EventDispatcherInterface::class, EventDispatcher::class);

        $bundle = new TilttekBadgesBundle();
        $extension = $bundle->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);
        $extension->load([['store' => 'memory', 'badges' => $badges]], $container);
        $bundle->build($container);

        return $container;
    }
}
