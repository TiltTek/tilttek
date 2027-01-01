<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\DependencyInjection;

use Override;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Contract\ClaimStore;
use Tilttek\Badges\Contract\Holders;
use Tilttek\Badges\Contract\Wallet;

/**
 * Refuses a badge of the configuration whose setting needs a service the application did not register: without it, the
 * setting would do nothing, or keep the badge from everyone. A compiler pass, since the services of the application are
 * known only once every extension is loaded. A catalog the application puts in place of the configuration's is not read.
 */
final class RequiredServicesPass implements CompilerPassInterface
{
    private const string PARAMETER = '.tilttek_badges.needs';

    /**
     * Notes what the badges of the catalog need, for the pass to check.
     */
    public static function expect(ContainerBuilder $container, Catalog $catalog): void
    {
        $needs = [];

        foreach ($catalog->all() as $badge) {
            $settings = [
                'limit' => null === $badge->limit ? null : Holders::class,
                'price' => null === $badge->price ? null : Wallet::class,
                'requestable' => $badge->requestable ? ClaimStore::class : null,
                'nominable' => $badge->nominable ? ClaimStore::class : null,
            ];

            foreach (array_filter($settings) as $setting => $service) {
                $needs[] = ['badge' => $badge->code, 'setting' => $setting, 'service' => $service];
            }
        }

        $container->setParameter(self::PARAMETER, $needs);
    }

    #[Override]
    public function process(ContainerBuilder $container): void
    {
        /** @var list<array{badge: string, setting: string, service: class-string}> $needs */
        $needs = $container->hasParameter(self::PARAMETER) ? $container->getParameter(self::PARAMETER) : [];

        foreach ($needs as ['badge' => $badge, 'setting' => $setting, 'service' => $service]) {
            if (!$container->has($service)) {
                throw new InvalidConfigurationException(\sprintf('The badge "%s" sets "%s", which needs the service %s: register it, or remove the setting.', $badge, $setting, $service));
            }
        }
    }
}
