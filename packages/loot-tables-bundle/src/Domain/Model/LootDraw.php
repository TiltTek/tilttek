<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Domain\Model;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Tilttek\LootTables\Draw\DrawSource;
use Tilttek\LootTables\Draw\LootResult;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTables\Draw\RevealedDraw;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\ReengagementAnswer;

/**
 * The draw of one unit of an option on an order line: committed when the order is placed — its secret seed kept, its
 * commitment to the box shown —, revealed once the order is paid, or entered from physical dice at a register.
 *
 * Its identifier is derived from the order, the line, the option and the unit, so that each unit has one draw. The
 * roll comes from the seed alone: the client seed the library mixes in is this identifier, public and fixed before the
 * seed was drawn. The seed stays secret until the reveal, then is published once in the proof, so that anyone may roll
 * the draw again. A draw of a text keeps the list it is drawn from as it was when committed.
 *
 * When the box changed between the order and the payment, the draw is offered again: a new seed, committed to the box
 * as it stands, shown to the buyer, who accepts it — the unit is then drawn under that commitment — or refuses it — the
 * unit is never drawn, and refunded. The first commitment stays kept, as shown.
 *
 * Its dates are kept and given in UTC, whatever the time zone of those it is given.
 */
#[ORM\Entity]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_loot_draw_order', columns: ['order_number'])]
final class LootDraw
{
    public const string TABLE = 'tilttek_loot_draw';

    /** What the order line keeps of a unit whose new commitment the buyer refused. */
    public const string REFUSED = 'Refunded: the box changed before the draw, and its new commitment was refused.';

    /** @var array{source: string, faces: list<int>}|null */
    #[ORM\Column(name: 'result', type: 'json', nullable: true)]
    private ?array $result = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(name: 'proof', type: 'json', nullable: true)]
    private ?array $proof = null;

    #[ORM\Column(name: 'drawn', type: 'text', nullable: true)]
    private ?string $drawn = null;

    #[ORM\Column(name: 'revealed_at', type: 'datetime_utc_immutable', nullable: true)]
    private ?DateTimeImmutable $revealedAt = null;

    // A fresh seed, never the first: the shop knew the first one when the box changed, and could have chosen the change.
    #[ORM\Column(name: 'offered_seed', length: 64, nullable: true)]
    private ?string $offeredSeed = null;

    #[ORM\Column(name: 'offered_commitment', length: 64, nullable: true)]
    private ?string $offeredCommitment = null;

    #[ORM\Column(name: 'offered_box_commitment', length: 64, nullable: true)]
    private ?string $offeredBoxCommitment = null;

    #[ORM\Column(name: 'offered_at', type: 'datetime_utc_immutable', nullable: true)]
    private ?DateTimeImmutable $offeredAt = null;

    #[ORM\Column(name: 'answer', length: 16, nullable: true, enumType: ReengagementAnswer::class)]
    private ?ReengagementAnswer $answer = null;

    #[ORM\Column(name: 'answered_at', type: 'datetime_utc_immutable', nullable: true)]
    private ?DateTimeImmutable $answeredAt = null;

    // Two answers given at once are both read as awaited: only the first one saved counts.
    #[ORM\Version]
    #[ORM\Column(name: 'version', type: 'integer')]
    private int $version = 1;

    /**
     * @param list<string>|null $texts
     */
    private function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'id', length: 32)]
        private readonly string $id,
        #[ORM\Column(name: 'order_number', length: 64)]
        private readonly string $orderNumber,
        #[ORM\Column(name: 'line', length: 180)]
        private readonly string $line,
        #[ORM\Column(name: 'option_code', length: 32)]
        private readonly string $option,
        #[ORM\Column(name: 'unit', type: 'integer')]
        private readonly int $unit,
        #[ORM\Column(name: 'drawer', length: 64)]
        private readonly string $drawer,
        #[ORM\Column(name: 'seed', length: 64, nullable: true)]
        private readonly ?string $seed,
        #[ORM\Column(name: 'commitment', length: 64, nullable: true)]
        private readonly ?string $commitment,
        #[ORM\Column(name: 'texts', type: 'json', nullable: true)]
        private readonly ?array $texts,
        // Nullable for physical dice and for the draws committed before the column was added.
        #[ORM\Column(name: 'box_commitment', length: 64, nullable: true)]
        private readonly ?string $boxCommitment,
        #[ORM\Column(name: 'created_at', type: 'datetime_utc_immutable')]
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * The identifier of the draw of one unit: 32 hexadecimal digits.
     */
    public static function idOf(string $order, string $line, string $option, int $unit): string
    {
        return substr(hash('sha256', json_encode([$order, $line, $option, $unit], \JSON_THROW_ON_ERROR)), 0, 32);
    }

    /**
     * A draw committed: its seed kept secret until it is revealed, its commitment to the box shown at once.
     *
     * @param PendingDraw       $pending its seed and nonce
     * @param LootBox           $box     the box as it stands when the order is placed, the one the buyer pays for
     * @param list<string>|null $texts   the list a text is drawn from, for a text
     */
    public static function commit(string $order, string $line, string $option, int $unit, string $drawer, PendingDraw $pending, LootBox $box, ?array $texts, DateTimeImmutable $at): self
    {
        return new self(self::idOf($order, $line, $option, $unit), $order, $line, $option, $unit, $drawer, $pending->seed->hex(), $pending->commitment()->hex, $texts, $pending->commitmentTo($box), self::utc($at));
    }

    /**
     * A draw of physical dice, entered as they fell, never committed.
     */
    public static function physical(string $order, string $line, string $option, int $unit, string $drawer, LootResult $result, string $drawn, DateTimeImmutable $at): self
    {
        $draw = new self(self::idOf($order, $line, $option, $unit), $order, $line, $option, $unit, $drawer, null, null, null, null, self::utc($at));
        $draw->enter($result, $drawn, $at);

        return $draw;
    }

    /**
     * The client seed the reveal rolls with: the identifier of the draw, public and fixed before its seed was drawn.
     */
    public function clientSeedOfReveal(): string
    {
        return $this->id;
    }

    /**
     * Records the reveal of the committed draw, with its proof and what the order line keeps of it.
     *
     * @throws LootDrawRefused when the draw was revealed or refused already, awaits the buyer's answer to a new
     *                         commitment, was never committed, was rolled with another seed or another client seed, or
     *                         from a box other than the one its commitment was shown for
     */
    public function reveal(RevealedDraw $revealed, string $drawn, DateTimeImmutable $at): void
    {
        $this->checkOpen();

        if ($this->awaitsAnswer()) {
            throw LootDrawRefused::awaitsAnswer($this->id);
        }

        if ($revealed->roll->seed->hex() !== $this->boundSeed() || $revealed->roll->clientSeed !== $this->id) {
            throw LootDrawRefused::notCommitted($this->orderNumber, $this->line, $this->option, $this->unit);
        }

        $proof = $revealed->proof();
        $boxCommitment = $this->boxCommitment();

        if (null !== $boxCommitment && $proof['box_commitment'] !== $boxCommitment) {
            throw LootDrawRefused::boxChanged($this->id);
        }

        $this->result = ['source' => DrawSource::Verifiable->value, 'faces' => $revealed->result->faces()];
        $this->proof = $proof;
        $this->drawn = $drawn;
        $this->revealedAt = self::utc($at);
    }

    /**
     * Whether the draw is to be revealed from this box: the one its commitment binds, or any box for physical dice and
     * for a draw committed before 0.2.0-alpha, which no commitment to a box binds.
     */
    public function isBoundTo(LootBox $box): bool
    {
        $boxCommitment = $this->boxCommitment();

        return null === $boxCommitment || $this->pending()->commitmentTo($box) === $boxCommitment;
    }

    /**
     * Offers the buyer a new commitment, to the box as it stands, in place of the one shown when the order was placed;
     * an offer not answered yet is replaced, an accepted one is offered again.
     *
     * @param PendingDraw $pending a seed never used by this draw, drawn now
     *
     * @throws LootDrawRefused when the draw was revealed or refused already, was never committed to a box, or the seed
     *                         was used by this draw before
     */
    public function offer(PendingDraw $pending, LootBox $box, DateTimeImmutable $at): void
    {
        $this->checkOpen();
        $seed = $pending->seed->hex();

        if (null === $this->boxCommitment) {
            throw LootDrawRefused::notCommitted($this->orderNumber, $this->line, $this->option, $this->unit);
        }

        if ($seed === $this->seed || $seed === $this->offeredSeed) {
            throw LootDrawRefused::seedReused($this->id);
        }

        $this->offeredSeed = $seed;
        $this->offeredCommitment = $pending->commitment()->hex;
        $this->offeredBoxCommitment = $pending->commitmentTo($box);
        $this->offeredAt = self::utc($at);
        $this->answer = null;
        $this->answeredAt = null;
    }

    /**
     * The buyer accepts the new commitment: the unit is drawn under it.
     *
     * @throws LootDrawRefused when no new commitment awaits an answer
     */
    public function accept(DateTimeImmutable $at): void
    {
        $this->record(ReengagementAnswer::Accepted, $at);
    }

    /**
     * The buyer refuses the new commitment: the unit is never drawn, and the order line keeps `REFUSED`.
     *
     * @throws LootDrawRefused when no new commitment awaits an answer
     */
    public function refuse(DateTimeImmutable $at): void
    {
        $this->record(ReengagementAnswer::Refused, $at);
        $this->drawn = self::REFUSED;
    }

    /**
     * Records physical dice in place of the committed draw.
     *
     * @throws LootDrawRefused when the draw was revealed or refused already
     */
    public function enter(LootResult $result, string $drawn, DateTimeImmutable $at): void
    {
        $this->checkOpen();
        $this->result = ['source' => DrawSource::Physical->value, 'faces' => $result->faces()];
        $this->drawn = $drawn;
        $this->revealedAt = self::utc($at);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function orderNumber(): string
    {
        return $this->orderNumber;
    }

    public function line(): string
    {
        return $this->line;
    }

    public function option(): string
    {
        return $this->option;
    }

    public function unit(): int
    {
        return $this->unit;
    }

    public function drawer(): string
    {
        return $this->drawer;
    }

    /**
     * The commitment of `tilttek/dice` to the seed and the nonce the draw is bound to — the new seed's once the buyer
     * accepted a new commitment —, or `null` for physical dice.
     */
    public function commitment(): ?string
    {
        return $this->isAccepted() ? $this->offeredCommitment : $this->commitment;
    }

    /**
     * The commitment to the seed, the nonce and the box the draw is bound to, `PendingDraw::commitmentTo()`: the value
     * shown to the buyer — before the payment, or as a new commitment they accepted —, which the proof's
     * `box_commitment` must equal. `null` for physical dice, and for a draw committed before 0.2.0-alpha, which only its
     * seed's commitment binds.
     */
    public function boxCommitment(): ?string
    {
        return $this->isAccepted() ? $this->offeredBoxCommitment : $this->boxCommitment;
    }

    /**
     * What the draw is bound to, as the buyer was shown it: the commitment to the box, or the seed's alone for a draw
     * committed before 0.2.0-alpha; `null` for physical dice.
     */
    public function shownCommitment(): ?string
    {
        return $this->boxCommitment() ?? $this->commitment();
    }

    /**
     * The commitment shown when the order was placed, kept as it was after a new one is accepted.
     */
    public function firstCommitment(): ?string
    {
        return $this->boxCommitment ?? $this->commitment;
    }

    /**
     * The new commitment to the box as it stands, offered when the box changed since the order was placed, answered or
     * not; `null` when none was offered.
     */
    public function offeredCommitment(): ?string
    {
        return $this->offeredBoxCommitment;
    }

    public function offeredAt(): ?DateTimeImmutable
    {
        return $this->offeredAt;
    }

    /**
     * Whether a new commitment awaits the buyer's answer: the draw is neither revealed nor refunded until then.
     */
    public function awaitsAnswer(): bool
    {
        return null !== $this->offeredBoxCommitment && !$this->answer instanceof ReengagementAnswer;
    }

    public function answer(): ?ReengagementAnswer
    {
        return $this->answer;
    }

    public function answeredAt(): ?DateTimeImmutable
    {
        return $this->answeredAt;
    }

    public function isRefused(): bool
    {
        return ReengagementAnswer::Refused === $this->answer;
    }

    /**
     * The pending draw to reveal, with `clientSeedOfReveal()`: the new seed's once the buyer accepted a new commitment.
     *
     * @throws LootDrawRefused for physical dice, never committed
     */
    public function pending(): PendingDraw
    {
        $seed = $this->boundSeed();

        return null === $seed
            ? throw LootDrawRefused::notCommitted($this->orderNumber, $this->line, $this->option, $this->unit) : PendingDraw::restore($seed);
    }

    /**
     * The seed of a verifiable draw once it is revealed, as 64 hexadecimal digits: its SHA-256 is the commitment the
     * draw is bound to. `null` while it is secret, and for physical dice.
     */
    public function revealedSeed(): ?string
    {
        return null === $this->proof ? null : $this->boundSeed();
    }

    /**
     * @return list<string>|null the list a text is drawn from
     */
    public function texts(): ?array
    {
        return $this->texts;
    }

    public function isRevealed(): bool
    {
        return $this->revealedAt instanceof DateTimeImmutable;
    }

    /**
     * The result of the draw in its box, once revealed or entered.
     */
    public function result(LootBox $box): ?LootResult
    {
        return null === $this->result ? null : LootResult::ofFaces($box, $this->result['faces'], DrawSource::from($this->result['source']));
    }

    /**
     * @return array<string, mixed>|null the published proof of a verifiable draw, once revealed
     */
    public function proof(): ?array
    {
        return $this->proof;
    }

    /**
     * What the order line keeps of the draw, once revealed or entered.
     */
    public function drawn(): ?string
    {
        return $this->drawn;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function revealedAt(): ?DateTimeImmutable
    {
        return $this->revealedAt;
    }

    private static function utc(DateTimeImmutable $at): DateTimeImmutable
    {
        return $at->setTimezone(new DateTimeZone('UTC'));
    }

    private function checkOpen(): void
    {
        if ($this->isRevealed()) {
            throw LootDrawRefused::alreadyRevealed($this->id);
        }

        if ($this->isRefused()) {
            throw LootDrawRefused::refusedByBuyer($this->id);
        }
    }

    private function isAccepted(): bool
    {
        return ReengagementAnswer::Accepted === $this->answer;
    }

    private function boundSeed(): ?string
    {
        return $this->isAccepted() ? $this->offeredSeed : $this->seed;
    }

    private function record(ReengagementAnswer $answer, DateTimeImmutable $at): void
    {
        if (!$this->awaitsAnswer()) {
            throw LootDrawRefused::noOffer($this->id);
        }

        $this->answer = $answer;
        $this->answeredAt = self::utc($at);
    }
}
