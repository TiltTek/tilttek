<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Attempts;
use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;
use Tilttek\GameNightBundle\Application\NewId;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Application\OpenGames;
use Tilttek\GameNightBundle\Infrastructure\Form\TableData;
use Tilttek\GameNightBundle\Infrastructure\Form\TableType;

/**
 * The tables of a night and who sits at them, for those who run it.
 */
final readonly class TablesController
{
    public const string ADD = 'tilttek_game_night_table_add';

    public const string EDIT = 'tilttek_game_night_table_edit';

    public const string REMOVE = 'tilttek_game_night_table_remove';

    public const string SEAT = 'tilttek_game_night_seat';

    public const string UNREGISTER = 'tilttek_game_night_unregister';

    public function __construct(
        private Screens $screens,
        private GameNights $nights,
        private NightReader $reader,
        private NightLines $lines,
        private OpenGames $games,
        private MemberDirectory $directory,
        private FormFactoryInterface $forms,
    ) {
    }

    /**
     * A new table, for the game of the address when it has one.
     */
    public function add(Request $request, string $night): Response
    {
        $kept = $this->run($night);
        $asked = $request->query->getString('game');
        $game = '' === $asked ? null : $this->open($asked);
        $data = TableData::for($game);
        $data->key = NewId::key();

        return $this->form($request, $kept, $data, null, $game?->id);
    }

    /**
     * A table of the night, with the game of the address in place of its own when it has one.
     */
    public function edit(Request $request, string $night, string $table): Response
    {
        $kept = $this->run($night);
        $current = $kept->table($table) ?? throw new NotFoundHttpException('No such table.');
        $asked = $request->query->getString('game');

        return $this->form($request, $kept, TableData::of($current), $current, '' === $asked || $asked === $current->game ? $current->game : $this->open($asked)->id);
    }

    public function remove(Request $request, string $night, string $table): RedirectResponse
    {
        return $this->act($request, $night, fn (): mixed => $this->nights->removeTable($night, $table), 'table');
    }

    /**
     * Seats the member of the field "member" at the table of the field "table", or at none when it is empty.
     */
    public function seat(Request $request, string $night): RedirectResponse
    {
        $seated = $request->request->getString('member');
        $table = $request->request->getString('table');

        return $this->act($request, $night, fn (): mixed => $this->nights->seat($night, $seated, '' === $table ? null : $table), 'seat');
    }

    /**
     * Withdraws the sign-up of the member of the field "member", who told their host that they do not come.
     */
    public function unregister(Request $request, string $night): RedirectResponse
    {
        $gone = $request->request->getString('member');

        return $this->act($request, $night, fn (): mixed => $this->nights->withdraw($night, $gone), 'signup');
    }

    private function form(Request $request, GameNight $night, TableData $data, ?Table $current, ?string $game): Response
    {
        $form = $this->forms->create(TableType::class, $data, ['leaders' => $this->leaders($night, $current, $this->screens->member()), 'title' => null === $game ? null : $this->lines->titles([$game])[$game]]);
        $form->handleRequest($request);

        $id = $current->id ?? NewId::table($data->key);

        if ($this->screens->submit($form, fn (): null => $this->keep($night->id, $data->table($id, $game), $data->seen), 'table')) {
            return $this->screens->redirect(PlanningController::MANAGE, ['night' => $night->id, 'saved' => 1]);
        }

        return $this->screens->render($request, 'table.html.twig', ['night' => $night->id, 'table' => $current?->id], $form);
    }

    /**
     * Adds the table, or changes the one the form was shown with. Sent twice, the form changes it once.
     *
     * @throws NightConflict when somebody else changed or removed the table since
     */
    private function keep(string $night, Table $table, ?string $seen): null
    {
        $kept = Attempts::run(function () use ($night, $table, $seen): bool {
            $current = $this->nights->get($night)->table($table->id);

            if (!\in_array(TableData::mark($current), [$seen, TableData::mark($table)], true)) {
                return false;
            }

            $this->nights->addTable($night, $table, $current);

            return true;
        });

        // Out of the attempts, which would try again a change that can no longer be made.
        return $kept ? null : throw NightConflict::changed($night);
    }

    /**
     * Those who may lead a table: the hosts, the members who hold a place, and the one who leads it already.
     *
     * @return array<string, string>
     */
    private function leaders(GameNight $night, ?Table $current, string $viewer): array
    {
        $members = array_map(static fn (Registration $registration): string => $registration->member, $night->confirmed());

        if (null !== $current?->leader) {
            $members[] = $current->leader;
        }

        $leaders = $this->directory->hosts() + $this->lines->names([$night->host, ...$members], $viewer);
        asort($leaders, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $leaders;
    }

    private function run(string $night): GameNight
    {
        $member = $this->screens->member();

        return $this->screens->found(fn (): GameNight => $this->reader->run($night, $member));
    }

    private function open(string $game): Entry
    {
        return $this->games->find($game) ?? throw new NotFoundHttpException('No such game.');
    }

    /**
     * @param callable(): mixed $change
     */
    private function act(Request $request, string $night, callable $change, string $refused): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, function () use ($night, $member, $change): void {
            $this->reader->run($night, $member);
            $change();
        }, [PlanningController::MANAGE, ['night' => $night]], refused: $refused);
    }
}
