<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\Twig;

use Phil\Resource\ResourceReference;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\DiceTowerBundle\Application\Contract\TableAccess;
use Tilttek\DiceTowerBundle\Application\DiceTower;
use Tilttek\DiceTowerBundle\Application\TowerEntry;
use Tilttek\DiceTowerBundle\Application\TowerTopics;
use Tilttek\DiceTowerBundle\Infrastructure\Http\TowerEntriesController;
use Tilttek\DiceTowerBundle\Infrastructure\Mercure\TowerSubscriptions;
use Twig\Attribute\AsTwigFunction;
use Twig\Environment;

/**
 * The tower in templates:
 *
 * - `dice_tower(table, names, title, announce, texts)` draws a table's tower for a viewer the application's `TableAccess`
 *   allows, and nothing for another: its last entries, and the Stimulus controller that adds each new one from the hub
 *   and reads what was missed from the log when the connection comes back; with `announce` false, screen readers are
 *   left to an accessible dice interface on the same page;
 * - `dice_tower_topic(table)` gives the topic of a table's tower;
 * - `dice_tower_kit(component)` names a component of the UX kit the overlay draws with.
 *
 * The names are those of the rollers the page may show, by reference: they reach the viewer's page only, never the
 * hub.
 *
 * @phpstan-import-type Result from TowerView
 */
final readonly class DiceTowerExtension
{
    public const string TEMPLATE = '@TilttekDiceTower/overlay.html.twig';

    public function __construct(
        private DiceTower $tower,
        private TableAccess $access,
        private TowerTopics $topics,
        private TowerSubscriptions $subscriptions,
        private TowerView $view,
        private KitComponents $kit = new KitComponents(),
        private ?UrlGeneratorInterface $urls = null,
    ) {
    }

    /**
     * @param array<string, string> $names
     * @param list<string>          $texts the words of the lists, `2L[coin,gem]`, to translate in a live roll
     */
    #[AsTwigFunction('dice_tower', needsEnvironment: true, isSafe: ['html'])]
    public function tower(Environment $twig, ResourceReference|string $table, array $names = [], ?string $title = null, bool $announce = true, array $texts = []): string
    {
        $view = $this->view($table, $names, $texts);

        return null === $view ? '' : $twig->render(self::TEMPLATE, ['tower' => $view, 'title' => $title, 'announce' => $announce]);
    }

    /**
     * What the overlay draws, or null for a viewer who may not watch the table.
     *
     * @param array<string, string> $names
     * @param list<string>          $texts the words of the lists, `2L[coin,gem]`, to translate in a live roll
     *
     * @return ?array{table: string, hub: ?string, entries_url: ?string, last: int, faces: array<string, array<array-key, string>>, texts: array<array-key, string>, names: array<string, string>, entries: list<array{position: int, roller: ?string, name: ?string, results: list<Result>}>}
     */
    public function view(ResourceReference|string $table, array $names = [], array $texts = []): ?array
    {
        $reference = $table instanceof ResourceReference ? $table : ResourceReference::fromString($table);

        if (!$this->access->canWatch($reference)) {
            return null;
        }

        $entries = $this->tower->entries($reference);
        $last = [] === $entries ? 0 : $entries[\count($entries) - 1]->position;

        return [
            'table' => $reference->toString(),
            'hub' => $this->subscriptions->subscribe($reference),
            'entries_url' => $this->entriesUrl($reference),
            'last' => $last,
            'faces' => $this->view->faces(),
            'texts' => $this->view->texts($texts),
            'names' => $names,
            'entries' => array_map(fn (TowerEntry $entry): array => $this->view->entry($entry, $names), $entries),
        ];
    }

    #[AsTwigFunction('dice_tower_topic')]
    public function topic(ResourceReference|string $table): string
    {
        return $this->topics->topic($table instanceof ResourceReference ? $table : ResourceReference::fromString($table));
    }

    #[AsTwigFunction('dice_tower_kit')]
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }

    private function entriesUrl(ResourceReference $table): ?string
    {
        try {
            return $this->urls?->generate(TowerEntriesController::ROUTE, ['table' => $table->toString()]);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
