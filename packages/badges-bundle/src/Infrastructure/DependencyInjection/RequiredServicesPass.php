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
use Tilttek\Badges\ScanWindow;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;

/**
 * Refuses a badge of the configuration whose setting needs a service the application did not register: without it, the
 * setting would do nothing, or keep the badge from everyone. A compiler pass, since the services of the application are
 * known only once every extension is loaded. A catalog the application puts in place of the configuration's is not read.
 */
final class RequiredServicesPass implements CompilerPassInterface
{
    private const string PARAMETER = '.tilttek_badges.needs';

    private const string SCAN_PARAMETER = '.tilttek_badges.scan_codes';

    /**
     * What the scan codes need, and how the application brings it.
     */
    private const array SCAN_SERVICES = [
        MemberResolver::class => 'define the service that says who is signed in',
        'router' => 'enable framework.router',
        'security.csrf.token_manager' => 'install symfony/security-csrf and enable framework.csrf_protection',
        'twig' => 'install symfony/twig-bundle',
        'translator' => 'install symfony/translation',
    ];

    /**
     * Notes what the badges of the catalog need, for the pass to check.
     */
    public static function expect(ContainerBuilder $container, Catalog $catalog, bool $scanCodes): void
    {
        $container->setParameter(self::SCAN_PARAMETER, $scanCodes);
        $needs = [];

        foreach ($catalog->all() as $badge) {
            if ($badge->scan instanceof ScanWindow && !$scanCodes) {
                throw new InvalidConfigurationException(\sprintf('The badge "%s" sets "scan", which needs tilttek_badges.scan_codes: enable them, or remove the setting.', $badge->code));
            }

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

        if (true !== ($container->hasParameter(self::SCAN_PARAMETER) ? $container->getParameter(self::SCAN_PARAMETER) : false)) {
            return;
        }

        foreach (self::SCAN_SERVICES as $service => $remedy) {
            if (!$container->has($service)) {
                throw new InvalidConfigurationException(\sprintf('The scan codes need the service %s: %s.', $service, $remedy));
            }
        }
    }
}
