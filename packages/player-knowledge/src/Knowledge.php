<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use DateTimeImmutable;
use Tilttek\PlayerKnowledge\Contract\KnowledgeObserverInterface;
use Tilttek\PlayerKnowledge\Contract\KnowledgeStoreInterface;
use Tilttek\PlayerKnowledge\Event\KnowerForgotten;
use Tilttek\PlayerKnowledge\Event\KnowledgeEventInterface;
use Tilttek\PlayerKnowledge\Event\RevelationRetracted;
use Tilttek\PlayerKnowledge\Event\SecretChanged;
use Tilttek\PlayerKnowledge\Event\SecretRecorded;
use Tilttek\PlayerKnowledge\Event\SecretRemoved;
use Tilttek\PlayerKnowledge\Event\SecretRevealed;
use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Exception\KnowledgeConflict;
use Tilttek\PlayerKnowledge\Exception\KnowledgeRefused;
use Tilttek\PlayerKnowledge\Exception\SecretNotFound;
use Tilttek\PlayerKnowledge\Internal\Identifier;

/**
 * What the characters and players of a campaign know: the secrets of the game master, revealed to a character, to a
 * player out of character, or to every one of them, each revelation dated; shared from one character to another; taken
 * back; and read as a page of what one perspective knows, or as a snapshot a page asks of every entry it shows.
 *
 * Each change reads what it needs, checks it, keeps it and tells the observer once; a change that changes nothing keeps
 * and tells nothing. Who may reveal — the game master, the player of a character who shares — is the application's to
 * check before calling. The service keeps no state between calls.
 */
final readonly class Knowledge
{
    /** The most secrets a campaign holds. */
    public const int MAX_SECRETS = 5_000;

    /** The most knowers one call reveals a secret to. */
    public const int MAX_KNOWERS = 500;

    public function __construct(
        private KnowledgeStoreInterface $store,
        private ?KnowledgeObserverInterface $observer = null,
    ) {
    }

    /**
     * Records a secret of the campaign, revealed to nobody yet.
     *
     * @throws InvalidKnowledge  when an identifier or the title is out of its shape
     * @throws KnowledgeRefused  when the campaign holds 5 000 secrets already
     * @throws KnowledgeConflict when a secret has the identifier
     */
    public function record(string $id, string $campaign, string $title, ?Origin $origin = null): Secret
    {
        $secret = new Secret($id, $campaign, $title, $origin);

        if ($this->store->countSecrets($campaign) >= self::MAX_SECRETS) {
            throw KnowledgeRefused::because(\sprintf('The campaign %s holds %d secrets already.', $campaign, self::MAX_SECRETS));
        }

        $kept = $this->store->save($secret);
        $this->tell(new SecretRecorded($id, $campaign));

        return $kept;
    }

    /**
     * @throws SecretNotFound when no secret has the identifier
     */
    public function secret(string $id): Secret
    {
        return $this->store->secret($id) ?? throw SecretNotFound::secret($id);
    }

    /**
     * The secrets of the campaign, in the order they were recorded: what the game master sees.
     *
     * @return list<Secret>
     */
    public function secrets(string $campaign): array
    {
        return $this->store->secrets($campaign);
    }

    /**
     * Changes the title of a secret, and its origin when one is given.
     *
     * @throws SecretNotFound
     * @throws InvalidKnowledge  when the title is not one
     * @throws KnowledgeConflict when the secret changed since it was read
     */
    public function retitle(string $id, string $title, ?Origin $origin = null): Secret
    {
        $secret = $this->secret($id);
        $changed = $secret->with(title: $title, origin: $origin);

        if ($changed->title === $secret->title && ($changed->origin?->equals($secret->origin) ?? !$secret->origin instanceof Origin)) {
            return $secret;
        }

        $kept = $this->store->save($changed);
        $this->tell(new SecretChanged($id, $secret->campaign));

        return $kept;
    }

    /**
     * Erases a secret with every revelation of it.
     *
     * @throws SecretNotFound
     * @throws KnowledgeConflict when the secret changed since it was read
     */
    public function remove(string $id): void
    {
        $secret = $this->secret($id);
        $this->store->delete($secret);
        $this->tell(new SecretRemoved($id, $secret->campaign));
    }

    /**
     * Reveals a secret to knowers — characters, players, every character, every player —, and returns the revelations
     * kept: a knower who knew it already keeps their first revelation, and one given twice counts once.
     *
     * @param list<Knower> $knowers 1 to 500
     *
     * @return list<Revelation> those kept, in the order the knowers were given; none when all knew it already
     *
     * @throws SecretNotFound
     * @throws InvalidKnowledge  when no knower or more than 500 are given, the member or the session is not an
     *                           identifier, or the means is Shared, which share() records
     * @throws KnowledgeConflict when another request revealed it to one of them meanwhile; nothing is kept
     */
    public function reveal(string $secret, array $knowers, DateTimeImmutable $at, string $by, Means $means = Means::Told, ?string $session = null): array
    {
        if (Means::Shared === $means) {
            throw InvalidKnowledge::because('A secret is shared by share(), which names the character who shares it.');
        }

        return $this->keep($this->secret($secret), $knowers, $at, $by, $means, $session, null);
    }

    /**
     * Records that a character told a secret it knows to other characters of its campaign. It returns nothing, alike
     * whether the characters knew the secret already or not: which of them did is theirs to know, not the sharer's; the
     * observer hears of the new revelations, and whoKnows() lists them for the game master.
     *
     * @param list<string> $characters 1 to 500, by identifier
     *
     * @throws SecretNotFound
     * @throws InvalidKnowledge  when an identifier is not one, or no character or more than 500 are given
     * @throws KnowledgeRefused  when the character does not know the secret, or tells it to itself
     * @throws KnowledgeConflict when another request revealed it to one of them meanwhile; nothing is kept
     */
    public function share(string $secret, string $from, array $characters, DateTimeImmutable $at, string $by, ?string $session = null): void
    {
        $this->bound($characters);
        $kept = $this->secret($secret);

        if (!$this->snapshot($kept->campaign, Perspective::inCharacter($from))->knows($secret)) {
            throw KnowledgeRefused::because(\sprintf('The character %s does not know the secret %s.', $from, $secret));
        }

        $knowers = array_map(Knower::character(...), $characters);

        if (array_any($knowers, static fn (Knower $knower): bool => $knower->id === $from)) {
            throw KnowledgeRefused::because(\sprintf('The character %s shares the secret %s with itself.', $from, $secret));
        }

        $this->keep($kept, $knowers, $at, $by, Means::Shared, $session, $from);
    }

    /**
     * Takes back the revelation of a secret to a knower: made by mistake, or undone by the game master. Revelations to
     * other knowers are kept, those it led to by share() included.
     *
     * @throws SecretNotFound
     * @throws KnowledgeRefused when the secret was never revealed to the knower
     */
    public function retract(string $secret, Knower $knower): void
    {
        $kept = $this->secret($secret);

        if (!$this->store->remove($secret, $knower)) {
            throw KnowledgeRefused::because(\sprintf('The secret %s was never revealed to %s.', $secret, $knower->key()));
        }

        $this->tell(new RevelationRetracted($secret, $kept->campaign, $knower->key()));
    }

    /**
     * Erases every revelation to a character or a player, in every campaign — a member who left, a character erased —,
     * and says how many there were; nothing is told when there were none.
     *
     * @throws InvalidKnowledge when the knower is every character or every player, whose revelations go with each secret
     */
    public function forget(Knower $knower): int
    {
        if ($knower->isEveryone()) {
            throw InvalidKnowledge::because('Forgetting is for one character or one player; the revelations to everyone go with each secret.');
        }

        $count = $this->store->forget($knower);

        if ($count > 0) {
            $this->tell(new KnowerForgotten($knower->key(), $count));
        }

        return $count;
    }

    /**
     * Who knows the secret: its revelations by date, the earliest first; what the game master sees.
     *
     * @return list<Revelation>
     *
     * @throws SecretNotFound
     */
    public function whoKnows(string $secret): array
    {
        $this->secret($secret);

        return $this->byDate($this->store->revelationsOf($secret));
    }

    /**
     * The page of what a perspective learned in the campaign: the first revelation of each secret it knows, by date,
     * the earliest first. The game master reads every revelation of the campaign this way.
     *
     * @return list<Revelation>
     *
     * @throws InvalidKnowledge when the campaign is not an identifier
     */
    public function learned(string $campaign, Perspective $perspective): array
    {
        Identifier::check($campaign, 'a campaign');
        $first = [];

        foreach ($this->byDate($this->revelationsFor($campaign, $perspective)) as $revelation) {
            $first[$revelation->secret] ??= $revelation;
        }

        return array_values($first);
    }

    /**
     * What a perspective knows of the campaign, read once, for a page to ask of every entry it shows.
     *
     * @throws InvalidKnowledge when the campaign is not an identifier
     */
    public function snapshot(string $campaign, Perspective $perspective): KnowledgeSnapshot
    {
        Identifier::check($campaign, 'a campaign');
        $known = [];

        if ($perspective->everything) {
            foreach ($this->store->secrets($campaign) as $secret) {
                $known[$secret->id] = null;
            }

            return new KnowledgeSnapshot($campaign, true, $known);
        }

        foreach ($this->learned($campaign, $perspective) as $revelation) {
            $known[$revelation->secret] = $revelation->at;
        }

        return new KnowledgeSnapshot($campaign, false, $known);
    }

    /**
     * What the player knows out of character that their character does not: the secrets a page warns about, so that
     * the player does not act on them in play.
     *
     * @return list<string> by secret, in the order they were first revealed
     *
     * @throws InvalidKnowledge when an identifier is not one
     */
    public function outOfCharacter(string $campaign, string $character, string $player): array
    {
        $inCharacter = $this->snapshot($campaign, Perspective::inCharacter($character));

        return array_values(array_filter(
            $this->snapshot($campaign, Perspective::atTable($character, $player))->secrets(),
            static fn (string $secret): bool => !$inCharacter->knows($secret),
        ));
    }

    /**
     * @param list<Knower> $knowers
     *
     * @return list<Revelation>
     */
    private function keep(Secret $secret, array $knowers, DateTimeImmutable $at, string $by, Means $means, ?string $session, ?string $from): array
    {
        $this->bound($knowers);
        Identifier::check($by, 'the member who revealed a secret');

        if (null !== $session) {
            Identifier::check($session, 'a session');
        }

        $known = [];
        foreach ($this->store->revelationsOf($secret->id) as $revelation) {
            $known[$revelation->knower->key()] = true;
        }

        $new = [];
        foreach ($knowers as $knower) {
            $key = $knower->key();

            if (!isset($known[$key])) {
                $known[$key] = true;
                $new[] = new Revelation($secret->id, $secret->campaign, $knower, $at, $by, $means, $session, $from);
            }
        }

        if ([] === $new) {
            return [];
        }

        $this->store->add($new);
        $this->tell(new SecretRevealed(
            $secret->id,
            $secret->campaign,
            array_map(static fn (Revelation $revelation): string => $revelation->knower->key(), $new),
            $means,
        ));

        return $new;
    }

    /**
     * Checked before anything is built from the list, so that its length bounds the work of a call.
     *
     * @param list<mixed> $knowers
     *
     * @throws InvalidKnowledge when the list is empty or longer than 500
     */
    private function bound(array $knowers): void
    {
        if ([] === $knowers || \count($knowers) > self::MAX_KNOWERS) {
            throw InvalidKnowledge::because(\sprintf('A secret is revealed to 1 to %d knowers at once.', self::MAX_KNOWERS));
        }
    }

    /**
     * @return list<Revelation>
     */
    private function revelationsFor(string $campaign, Perspective $perspective): array
    {
        return $this->store->revelationsIn($campaign, $perspective->everything ? null : $perspective->knowers);
    }

    /**
     * The revelations by date, the earliest first; those of the same moment in the order they were kept.
     *
     * @param list<Revelation> $revelations
     *
     * @return list<Revelation>
     */
    private function byDate(array $revelations): array
    {
        usort($revelations, static fn (Revelation $a, Revelation $b): int => $a->at <=> $b->at);

        return $revelations;
    }

    private function tell(KnowledgeEventInterface $event): void
    {
        $this->observer?->notify($event);
    }
}
