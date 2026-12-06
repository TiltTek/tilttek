<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Draw;

use Tilttek\Dice\Fairness\VerifiableRoll;

/**
 * A draw revealed: its result, and the roll of `tilttek/dice` it came from, seed included.
 */
final readonly class RevealedDraw
{
    public function __construct(
        public LootResult $result,
        public VerifiableRoll $roll,
    ) {
    }

    /**
     * What is published once the draw is revealed: the box, the faces, the version of the box drawn and the commitment
     * to it, the rewards each table gave, and the verifiable roll of `tilttek/dice` — enough for `LootDrawer::verify()`.
     *
     * @return array{box: string, box_fingerprint: string, box_commitment: string, faces: non-empty-list<int>, rewards: non-empty-list<array{table: string, face: int, entry: string, name: string}>, commitment: string, seed: string, client_seed: string, nonce: int, expression: string, rounding: string, result: list<array{expression: string, total: ?int, output: int|string|list<int|string>, merged_into: ?int, detail: array<string, mixed>}>}
     */
    public function proof(): array
    {
        $fingerprint = $this->result->box->fingerprint();

        return [
            'box' => $this->result->box->key,
            'box_fingerprint' => $fingerprint,
            'box_commitment' => PendingDraw::boxCommitment($this->roll->commitment->hex, $fingerprint),
            'faces' => $this->result->faces(),
            'rewards' => self::rewards($this->result),
            ...$this->roll->toArray(),
        ];
    }

    /**
     * What each table of the result gave: the table, the face, and the key and name of the entry.
     *
     * @return non-empty-list<array{table: string, face: int, entry: string, name: string}>
     */
    public static function rewards(LootResult $result): array
    {
        return array_map(static fn (Pick $pick): array => ['table' => $pick->table->key, 'face' => $pick->face, 'entry' => $pick->entry->key, 'name' => $pick->entry->name], $result->picks);
    }
}
