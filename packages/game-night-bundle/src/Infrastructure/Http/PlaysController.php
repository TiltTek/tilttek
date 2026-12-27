<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Psr\Clock\ClockInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightPlays;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\PlayedGame;
use Tilttek\GameNight\Registration;
use Tilttek\GameNightBundle\Application\NewId;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Application\OpenGames;
use Tilttek\GameNightBundle\Infrastructure\Form\PlayedData;
use Tilttek\GameNightBundle\Infrastructure\Form\PlayedType;

/**
 * The games played at a night, which those who run it send to the play log of the application.
 */
final readonly class PlaysController
{
    public const string RECORD = 'tilttek_game_night_played';

    /**
     * @param ?NightPlays $plays null when the application has no play log
     */
    public function __construct(
        private Screens $screens,
        private NightReader $reader,
        private NightLines $lines,
        private OpenGames $games,
        private FormFactoryInterface $forms,
        private ClockInterface $clock,
        private ?NightPlays $plays,
    ) {
    }

    public function record(Request $request, string $night, string $game): Response
    {
        $member = $this->screens->member();
        $plays = $this->plays ?? throw new NotFoundHttpException('No play log.');
        $kept = $this->screens->found(fn (): GameNight => $this->reader->run($night, $member));

        if (NightStatus::Published !== $kept->status || $kept->startsAt > $this->clock->now() || [] === $kept->tables) {
            throw new NotFoundHttpException('No game is played at this night yet.');
        }

        $entry = $this->games->find($game);

        if (!$entry instanceof Entry) {
            throw new NotFoundHttpException('No such game.');
        }

        $data = PlayedData::at($kept, $entry->id);
        $data->key = NewId::key();

        $form = $this->forms->create(PlayedType::class, $data, [
            'tables' => $this->tables($kept, $member),
            'players' => $this->lines->names(array_map(static fn (Registration $registration): string => $registration->member, $kept->confirmed()), $member),
        ]);
        $form->handleRequest($request);

        if ($this->screens->submit($form, static fn (): PlayedGame => $plays->record($kept->id, $data->table ?? '', $entry->id, array_values($data->players), $data->guests ?? 0, $data->minutes, NewId::play($data->key)), 'played')) {
            return $this->screens->redirect(PlanningController::MANAGE, ['night' => $kept->id, 'saved' => 1]);
        }

        return $this->screens->render($request, 'played.html.twig', ['night' => $kept->id, 'title' => $entry->details()->name], $form);
    }

    /**
     * @return array<string, array{number: int, game: string}> what names each table, by identifier
     */
    private function tables(GameNight $night, string $member): array
    {
        $tables = [];

        foreach ($this->lines->page($night, $member)->tables as $table) {
            $tables[$table->id] = ['number' => $table->number, 'game' => $table->title ?? ''];
        }

        return $tables;
    }
}
