<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Contract;

use Tilttek\PlayerKnowledge\Exception\KnowledgeConflict;
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\Revelation;
use Tilttek\PlayerKnowledge\Secret;

/**
 * Keeps the secrets, each at a version, and their revelations, at most one by secret and knower.
 */
interface KnowledgeStoreInterface
{
    /**
     * The secret, or null when none has the identifier.
     */
    public function secret(string $id): ?Secret;

    /**
     * The secrets of the campaign, in the order they were first kept.
     *
     * @return list<Secret>
     */
    public function secrets(string $campaign): array;

    /**
     * How many secrets the campaign holds.
     */
    public function countSecrets(string $campaign): int;

    /**
     * Keeps the secret at the next version, and returns it. A secret at version 0 is new; any other is kept only when
     * the store holds it at that version.
     *
     * @throws KnowledgeConflict when the secret is new and the store has one of its identifier, or the store holds it at
     *                           another version; nothing is kept
     */
    public function save(Secret $secret): Secret;

    /**
     * Erases the secret and every revelation of it, when the store holds it at its version.
     *
     * @throws KnowledgeConflict when the store holds it at another version, or not at all; nothing is erased
     */
    public function delete(Secret $secret): void;

    /**
     * The revelations of the secret, in the order they were kept.
     *
     * @return list<Revelation>
     */
    public function revelationsOf(string $secret): array;

    /**
     * The revelations of the secrets of the campaign, in the order they were kept, to the knowers given only, or to
     * anyone when none are given.
     *
     * @param list<Knower>|null $knowers
     *
     * @return list<Revelation>
     */
    public function revelationsIn(string $campaign, ?array $knowers = null): array;

    /**
     * Keeps the revelations, all or none.
     *
     * @param non-empty-list<Revelation> $revelations
     *
     * @throws KnowledgeConflict when one of them reveals a secret to a knower who already holds a revelation of it, or a
     *                           secret the store does not hold; nothing is kept
     */
    public function add(array $revelations): void;

    /**
     * Erases the revelation of the secret to the knower; true when there was one.
     */
    public function remove(string $secret, Knower $knower): bool;

    /**
     * Erases every revelation to the knower, in every campaign, and says how many there were.
     */
    public function forget(Knower $knower): int;
}
