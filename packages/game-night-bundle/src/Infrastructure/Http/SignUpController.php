<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNightBundle\Application\NightReader;

/**
 * What a member does at a night: sign up, withdraw, sit at a table and vote, for themself only.
 */
final readonly class SignUpController
{
    public const string REGISTER = 'tilttek_game_night_register';

    public const string WITHDRAW = 'tilttek_game_night_withdraw';

    public const string SIT = 'tilttek_game_night_sit';

    public const string VOTE = 'tilttek_game_night_vote';

    public const string UNVOTE = 'tilttek_game_night_unvote';

    public function __construct(
        private Screens $screens,
        private GameNights $nights,
        private NightReader $reader,
    ) {
    }

    public function register(Request $request, string $night): RedirectResponse
    {
        $guest = '1' === $request->request->getString('guest');

        return $this->act($request, $night, fn (string $member): mixed => $this->nights->register($night, $member, $guest), 'signup');
    }

    public function withdraw(Request $request, string $night): RedirectResponse
    {
        return $this->act($request, $night, fn (string $member): mixed => $this->nights->withdraw($night, $member), 'signup');
    }

    /**
     * At the table of the field "table", or at none when it is empty.
     */
    public function sit(Request $request, string $night): RedirectResponse
    {
        $table = $request->request->getString('table');

        return $this->act($request, $night, fn (string $member): mixed => $this->nights->seat($night, $member, '' === $table ? null : $table), 'seat');
    }

    public function vote(Request $request, string $night): RedirectResponse
    {
        $game = $request->request->getString('game');

        return $this->act($request, $night, fn (string $member): mixed => $this->nights->vote($night, $member, $game), 'refused');
    }

    public function unvote(Request $request, string $night): RedirectResponse
    {
        return $this->act($request, $night, fn (string $member): mixed => $this->nights->withdrawVote($night, $member), 'refused');
    }

    /**
     * @param callable(string): mixed $change
     */
    private function act(Request $request, string $night, callable $change, string $refused): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, function () use ($night, $member, $change): void {
            // A draft is not found, rather than refused.
            $this->reader->night($night, $member);
            $change($member);
        }, [NightsController::SHOW, ['night' => $night]], refused: $refused);
    }
}
