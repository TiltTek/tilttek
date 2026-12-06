<?php

declare(strict_types=1);

namespace Tilttek\Raffle;

use Tilttek\Raffle\Beacon\Beacon;
use Tilttek\Raffle\Beacon\BeaconChain;
use Tilttek\Raffle\Contract\BeaconSignatureVerifier;
use Tilttek\Raffle\Drand\DrandChains;
use Tilttek\Raffle\Exception\InvalidRaffle;

/**
 * Checks a published proof, as any player can: the raffle drew from the source its stake demands, its entrants are
 * each listed once and hash to the hash announced, its randomness is the beacon round published after the entries
 * closed or the seed the organiser committed to, and drawing again from the seed gives the same names in the same
 * order. Given a signature verifier, it also verifies the beacon round's signature.
 *
 * A raffle drawn from a beacon names a chain the verifier trusts, with the public key pinned for it: by default the
 * public chains of drand, `DrandChains::pinned()`. A proof that names another chain, or a trusted chain with another
 * key, genesis, period or scheme, does not hold: its rounds could come from anyone.
 */
final readonly class RaffleVerifier
{
    /** @var non-empty-list<BeaconChain> */
    private array $chains;

    /**
     * @param ?list<BeaconChain> $chains the chains trusted, each with its public key; `DrandChains::pinned()` by default
     *
     * @throws InvalidRaffle when no chain is trusted, or a chain trusted has no public key
     */
    public function __construct(
        private ?BeaconSignatureVerifier $signatures = null,
        ?array $chains = null,
    ) {
        $chains ??= DrandChains::pinned();

        if ([] === $chains) {
            throw InvalidRaffle::because('A verifier trusts one beacon chain at least.');
        }

        foreach ($chains as $chain) {
            if (null === $chain->publicKey) {
                throw InvalidRaffle::because(\sprintf('The chain %s is trusted with its public key pinned.', $chain->hash));
            }
        }

        $this->chains = $chains;
    }

    /**
     * What breaks the proof, one sentence per fault; none for a proof that holds.
     *
     * @return list<string>
     */
    public function problems(RaffleProof $proof): array
    {
        $problems = [];

        if (Stake::Prize === $proof->stake && SeedSource::Beacon !== $proof->source) {
            $problems[] = 'A raffle with a prize draws from a beacon round, not from a seed of its organiser.';
        }

        if (Entrants::canonical($proof->entrants) !== $proof->entrants) {
            $problems[] = 'The entrants are not each listed once, in byte order.';
        }

        if (!hash_equals(Entrants::hash($proof->raffle, $proof->entrants), $proof->entrantsHash)) {
            $problems[] = 'The entrants do not hash to the hash announced when the entries closed.';
        }

        $randomness = SeedSource::Beacon === $proof->source ? $this->beaconProblems($proof, $problems) : $this->revealProblems($proof, $problems);

        if (!hash_equals(Entrants::seed($proof->raffle, $proof->entrantsHash, $randomness), $proof->seed)) {
            $problems[] = 'The seed of the draw is not the hash of the raffle, its entrants and its randomness.';
        }

        if (Selection::draw($proof->seed, $proof->entrants, min($proof->winners + $proof->alternates, \count($proof->entrants))) !== $proof->drawn) {
            $problems[] = 'The names drawn are not those the seed draws from the entrants.';
        }

        return $problems;
    }

    public function holds(RaffleProof $proof): bool
    {
        return [] === $this->problems($proof);
    }

    /**
     * The faults of a proof as published; a proof that does not read is one fault.
     *
     * @return list<string>
     */
    public function problemsOfJson(string $json): array
    {
        try {
            return $this->problems(RaffleProof::fromJson($json));
        } catch (InvalidRaffle $invalidRaffle) {
            return ['The proof does not read: '.$invalidRaffle->getMessage()];
        }
    }

    /**
     * @param list<string> $problems
     *
     * @param-out list<string> $problems
     */
    private function beaconProblems(RaffleProof $proof, array &$problems): string
    {
        $chain = $proof->chain;
        $beacon = $proof->beacon;

        if (!$chain instanceof BeaconChain || !$beacon instanceof Beacon) {
            $problems[] = 'A raffle drawn from a beacon names the chain and the round it drew from.';

            return '';
        }

        if (!$this->trusts($chain)) {
            $problems[] = \sprintf('The chain %s is not one the verifier trusts, with its public key pinned.', $chain->hash);
        }

        if ($beacon->round < $chain->firstRoundAfter($proof->sealedAt)) {
            $problems[] = 'The beacon round was published before the entries closed.';
        }

        if ($this->signatures instanceof BeaconSignatureVerifier && (null === $chain->publicKey || !$this->signatures->verify($chain, $beacon))) {
            $problems[] = 'The signature of the beacon round does not verify against the public key of its chain.';
        }

        return $beacon->randomness;
    }

    /**
     * Whether the chain is one of those trusted: the same hash, genesis, period and scheme, and the same public key.
     */
    private function trusts(BeaconChain $chain): bool
    {
        return array_any($this->chains, static fn (BeaconChain $trusted): bool => $trusted->isSame($chain) && $trusted->publicKey === $chain->publicKey);
    }

    /**
     * @param list<string> $problems
     *
     * @param-out list<string> $problems
     */
    private function revealProblems(RaffleProof $proof, array &$problems): string
    {
        $seed = (string) $proof->revealedSeed;

        if (!hash_equals((string) $proof->commitment, Raffle::commit($seed))) {
            $problems[] = 'The seed revealed does not match the commitment published when the raffle opened.';
        }

        return $seed;
    }
}
