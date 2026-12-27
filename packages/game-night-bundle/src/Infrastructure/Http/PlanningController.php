<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use DateInterval;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\Exception\NightRefused;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\Contract\VenueDirectory;
use Tilttek\GameNightBundle\Application\NewId;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Application\OpenGames;
use Tilttek\GameNightBundle\Infrastructure\Form\Checks;
use Tilttek\GameNightBundle\Infrastructure\Form\PlanData;
use Tilttek\GameNightBundle\Infrastructure\Form\PlanType;

/**
 * The nights a host plans, publishes, cancels and removes, and the page they run one from.
 */
final readonly class PlanningController
{
    public const string PLAN = 'tilttek_game_night_plan';

    public const string AGAIN = 'tilttek_game_night_again';

    public const string MANAGE = 'tilttek_game_night_manage';

    public const string PUBLISH = 'tilttek_game_night_publish';

    public const string CANCEL = 'tilttek_game_night_cancel';

    public const string DELETE = 'tilttek_game_night_delete';

    /**
     * @param bool $journal whether the games played go to a play log
     */
    public function __construct(
        private Screens $screens,
        private GameNights $nights,
        private NightReader $reader,
        private NightCatalog $catalog,
        private NightLines $lines,
        private OpenGames $games,
        private NightAccess $access,
        private MemberDirectory $directory,
        private VenueDirectory $venues,
        private FormFactoryInterface $forms,
        private ClockInterface $clock,
        private TranslatorInterface $translator,
        private bool $journal,
    ) {
    }

    public function plan(Request $request): Response
    {
        return $this->planned($request, $this->planner(), null);
    }

    /**
     * Another night like one the member runs: its venue, its length and its tables, a week later or as many as it takes to
     * be in the future.
     */
    public function again(Request $request, string $night): Response
    {
        $member = $this->planner();

        return $this->planned($request, $member, $this->screens->found(fn (): GameNight => $this->reader->run($night, $member)));
    }

    public function manage(Request $request, string $night): Response
    {
        $member = $this->screens->member();
        $read = $this->screens->found(fn (): GameNight => $this->reader->run($night, $member));

        return $this->screens->render($request, 'manage.html.twig', ['night' => $this->lines->page($read, $member), 'journal' => $this->journal]);
    }

    public function publish(Request $request, string $night): RedirectResponse
    {
        return $this->act($request, $night, fn (): mixed => $this->nights->publish($night), 'publish');
    }

    public function cancel(Request $request, string $night): Response
    {
        return $this->confirmed($request, $night) ?? $this->act($request, $night, function () use ($night): void {
            if (NightStatus::Draft === $this->nights->get($night)->status) {
                throw NightRefused::because('A draft night is removed, not cancelled: nobody has seen it.');
            }

            $this->nights->cancel($night);
        });
    }

    /**
     * Removes a draft: nobody else has seen it. A published night is cancelled, so that the members signed up are told.
     */
    public function delete(Request $request, string $night): Response
    {
        $member = $this->screens->member();

        return $this->confirmed($request, $night) ?? $this->screens->act($request, function () use ($night, $member): void {
            $kept = $this->reader->run($night, $member);

            if (NightStatus::Draft !== $kept->status) {
                throw NightRefused::because('Only a draft night is removed.');
            }

            $this->catalog->delete($kept);
        }, [NightsController::HOSTED, []], [self::MANAGE, ['night' => $night]]);
    }

    /**
     * A member who may plan nights.
     */
    private function planner(): string
    {
        $member = $this->screens->member();

        return $this->access->plans($member) || $this->access->manages($member) ? $member : throw new AccessDeniedException('The member may not plan game nights.');
    }

    private function planned(Request $request, string $member, ?GameNight $model): Response
    {
        $venues = $this->venues->open();
        $data = $model instanceof GameNight ? $this->like($model) : new PlanData();
        $data->key = NewId::key();
        $data->host = $member;
        $data->venue = isset($venues[$data->venue ?? '']) ? $data->venue : (1 === \count($venues) ? array_key_first($venues) : null);

        $form = $this->forms->create(PlanType::class, $data, ['venues' => $venues, 'hosts' => $this->access->manages($member) ? $this->hosts($member) : []]);
        $form->handleRequest($request);

        $id = NewId::night($data->key);

        if ($this->screens->submit($form, fn (): GameNight => $this->keep($data->night($id, $member, $model instanceof GameNight ? $this->tables($model) : [])))) {
            // A manager may plan for another host, and still runs the night.
            return $this->screens->redirect(self::MANAGE, ['night' => $id, 'saved' => 1]);
        }

        return $this->screens->render($request, 'plan.html.twig', ['model' => $model?->id, 'tables' => \count($model->tables ?? []), 'venues' => $venues], $form);
    }

    /**
     * Plans the night; the same form sent twice gives the night it planned the first time. Sent again with other values,
     * it is refused: nothing would say that they were lost.
     */
    private function keep(GameNight $night): GameNight
    {
        try {
            return $this->nights->plan($night->id, $night->startsAt, $night->endsAt, $night->venue, $night->host, $night->tables);
        } catch (NightConflict $nightConflict) {
            try {
                $kept = $this->nights->get($night->id);
            } catch (NightNotFound) {
                throw $nightConflict;
            }

            $same = $kept->startsAt->getTimestamp() === $night->startsAt->getTimestamp()
                && $kept->endsAt->getTimestamp() === $night->endsAt->getTimestamp()
                && $kept->venue === $night->venue
                && $kept->host === $night->host;

            return $same ? $kept : throw $nightConflict;
        }
    }

    private function like(GameNight $model): PlanData
    {
        $now = $this->clock->now();
        // In the default time zone, which the member reads: the night stays at 7 p.m. when the clocks change.
        $startsAt = $model->startsAt->setTimezone(new DateTimeZone(date_default_timezone_get()));

        do {
            $startsAt = $startsAt->add(new DateInterval('P7D'));
        } while ($startsAt <= $now);

        $data = new PlanData();
        $data->venue = $model->venue;
        $data->startsAt = PlanData::utc($startsAt);
        $data->endsAt = PlanData::utc($startsAt->add(new DateInterval(\sprintf('PT%dM', $model->minutes()))));

        return $data;
    }

    /**
     * The tables of a night for the next one, without their leaders, who have not been asked, nor the games the catalogue
     * no longer offers.
     *
     * @return list<Table>
     */
    private function tables(GameNight $model): array
    {
        return array_map(fn (Table $table): Table => new Table($table->id, $table->seats, null !== $table->game && $this->games->find($table->game) instanceof Entry ? $table->game : null), $model->tables);
    }

    /**
     * @return array<string, string>
     */
    private function hosts(string $member): array
    {
        $hosts = $this->directory->hosts();
        asort($hosts, \SORT_NATURAL | \SORT_FLAG_CASE);

        return [$member => $this->translator->trans('member.you', [], Checks::DOMAIN)] + $hosts;
    }

    /**
     * The page that asks to tick the box, or null once it is ticked.
     */
    private function confirmed(Request $request, string $night): ?Response
    {
        $this->screens->member();

        return '1' === $request->request->getString('confirm') ? null : $this->screens->redirect(self::MANAGE, ['night' => $night, 'refused' => 'unconfirmed']);
    }

    /**
     * @param callable(): mixed $change
     */
    private function act(Request $request, string $night, callable $change, string $refused = 'refused'): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, function () use ($night, $member, $change): void {
            $this->reader->run($night, $member);
            $change();
        }, [self::MANAGE, ['night' => $night]], refused: $refused);
    }
}
