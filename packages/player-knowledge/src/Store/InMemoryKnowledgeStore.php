<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Store;

use Override;
use Tilttek\PlayerKnowledge\Contract\KnowledgeStoreInterface;
use Tilttek\PlayerKnowledge\Exception\KnowledgeConflict;
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\Revelation;
use Tilttek\PlayerKnowledge\Secret;

/**
 * The secrets and their revelations in memory, for tests: they last as long as the object.
 */
final class InMemoryKnowledgeStore implements KnowledgeStoreInterface
{
    /** @var array<string, Secret> by identifier, in the order first kept */
    private array $secrets = [];

    /** @var array<string, Revelation> by secret and knower key, in the order kept */
    private array $revelations = [];

    #[Override]
    public function secret(string $id): ?Secret
    {
        return $this->secrets[$id] ?? null;
    }

    #[Override]
    public function secrets(string $campaign): array
    {
        return array_values(array_filter($this->secrets, static fn (Secret $secret): bool => $secret->campaign === $campaign));
    }

    #[Override]
    public function countSecrets(string $campaign): int
    {
        return \count($this->secrets($campaign));
    }

    #[Override]
    public function save(Secret $secret): Secret
    {
        if ($secret->version !== ($this->secrets[$secret->id]->version ?? 0)) {
            throw KnowledgeConflict::secret($secret->id);
        }

        return $this->secrets[$secret->id] = $secret->with(version: $secret->version + 1);
    }

    #[Override]
    public function delete(Secret $secret): void
    {
        if ($secret->version !== ($this->secrets[$secret->id]->version ?? null)) {
            throw KnowledgeConflict::secret($secret->id);
        }

        unset($this->secrets[$secret->id]);
        $this->revelations = array_filter($this->revelations, static fn (Revelation $revelation): bool => $revelation->secret !== $secret->id);
    }

    #[Override]
    public function revelationsOf(string $secret): array
    {
        return array_values(array_filter($this->revelations, static fn (Revelation $revelation): bool => $revelation->secret === $secret));
    }

    #[Override]
    public function revelationsIn(string $campaign, ?array $knowers = null): array
    {
        $keys = null === $knowers ? null : array_flip(array_map(static fn (Knower $knower): string => $knower->key(), $knowers));

        return array_values(array_filter(
            $this->revelations,
            static fn (Revelation $revelation): bool => $revelation->campaign === $campaign
                && (null === $keys || isset($keys[$revelation->knower->key()])),
        ));
    }

    #[Override]
    public function add(array $revelations): void
    {
        $added = [];

        foreach ($revelations as $revelation) {
            $key = $this->key($revelation->secret, $revelation->knower);

            if (!isset($this->secrets[$revelation->secret])) {
                throw KnowledgeConflict::secret($revelation->secret);
            }

            if (isset($this->revelations[$key]) || isset($added[$key])) {
                throw KnowledgeConflict::revelation($revelation->secret, $revelation->knower->key());
            }

            $added[$key] = $revelation;
        }

        $this->revelations = [...$this->revelations, ...$added];
    }

    #[Override]
    public function remove(string $secret, Knower $knower): bool
    {
        $key = $this->key($secret, $knower);
        $held = isset($this->revelations[$key]);
        unset($this->revelations[$key]);

        return $held;
    }

    #[Override]
    public function forget(Knower $knower): int
    {
        $before = \count($this->revelations);
        $this->revelations = array_filter($this->revelations, static fn (Revelation $revelation): bool => !$revelation->knower->equals($knower));

        return $before - \count($this->revelations);
    }

    private function key(string $secret, Knower $knower): string
    {
        return $secret."\n".$knower->key();
    }
}
