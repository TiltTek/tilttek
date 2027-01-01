<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Configuration;

use InvalidArgumentException;
use JsonException;
use Symfony\Component\Yaml\Yaml;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;

/**
 * What a site declares of its activity, carried from a test site to the live one: the verbs, their rules, and the
 * subscriptions by name with their verbs and their consent. A receiver's address and secret stay with each site, and
 * so do the members out of play.
 *
 * The file is JSON, `{"format": "tilttek/activity-configuration", "version": 1, "verbs": […], "rules": {…},
 * "webhooks": {…}}`, read strictly: an unknown key, a wrong type or an invalid verb refuses the whole file.
 */
final readonly class ActivityConfiguration
{
    public const string FORMAT = 'tilttek/activity-configuration';

    public const int VERSION = 1;

    /**
     * The largest file read, in bytes.
     */
    public const int MAX_BYTES = 1_048_576;

    /**
     * The deepest nesting of a file, as json_decode counts it: the document, the subscriptions, a subscription, its
     * verbs, a verb.
     */
    private const int DEPTH = 5;

    /**
     * @var array<string, array{verbs: list<string>, consent: bool}>
     */
    public array $webhooks;

    /**
     * @param array<string, array{verbs: list<string>, consent: bool}> $webhooks
     */
    public function __construct(
        public Verbs $verbs,
        array $webhooks = [],
    ) {
        ksort($webhooks, \SORT_STRING);
        $this->webhooks = $webhooks;
    }

    /**
     * @param iterable<WebhookSubscription> $subscriptions
     */
    public static function of(Verbs $verbs, iterable $subscriptions): self
    {
        $webhooks = [];

        foreach ($subscriptions as $subscription) {
            $webhooks[$subscription->name] = ['verbs' => $subscription->verbs->toArray()['verbs'], 'consent' => $subscription->consent];
        }

        return new self($verbs, $webhooks);
    }

    /**
     * @throws InvalidArgumentException when the file is not an export of this format and version
     */
    public static function fromJson(string $json): self
    {
        if (\strlen($json) > self::MAX_BYTES) {
            throw new InvalidArgumentException(\sprintf('The file is %d bytes; a configuration is at most %d.', \strlen($json), self::MAX_BYTES));
        }

        try {
            $data = json_decode($json, true, self::DEPTH, \JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new InvalidArgumentException('The file is not JSON: '.$jsonException->getMessage().'.', previous: $jsonException);
        }

        if (!\is_array($data) || self::FORMAT !== ($data['format'] ?? null) || self::VERSION !== ($data['version'] ?? null)) {
            throw new InvalidArgumentException(\sprintf('The file is not a configuration of tilttek/activity: "format" is "%s" and "version" is %d.', self::FORMAT, self::VERSION));
        }

        $unknown = array_diff(array_keys($data), ['format', 'version', 'verbs', 'rules', 'webhooks']);

        if ([] !== $unknown) {
            throw new InvalidArgumentException(\sprintf('The configuration has no key "%s".', implode('", "', $unknown)));
        }

        return new self(Verbs::of(self::patterns($data['verbs'] ?? [], 'verbs'), self::rules($data['rules'] ?? [])), self::webhooks($data['webhooks'] ?? []));
    }

    public function toJson(): string
    {
        $declared = $this->verbs->toArray();

        return json_encode(['format' => self::FORMAT, 'version' => self::VERSION, 'verbs' => $declared['verbs'], 'rules' => (object) $declared['rules'], 'webhooks' => (object) $this->webhooks], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * The bundle's configuration that declares the same, to paste into `config/packages/tilttek_activity.yaml`; each
     * subscription's address and secret are read from environment variables named after it.
     *
     * @throws InvalidArgumentException when two subscriptions would read the same variables, such as `a-b` and `a_b`
     */
    public function toYaml(): string
    {
        $declared = $this->verbs->toArray();
        $subscriptions = [];
        $named = [];

        foreach ($this->webhooks as $name => $webhook) {
            $variable = 'TILTTEK_ACTIVITY_WEBHOOK_'.strtoupper(strtr($name, '-', '_'));

            // Sharing the variables, the two would send to the same receiver with the same secret.
            if (isset($named[$variable])) {
                throw new InvalidArgumentException(\sprintf('The subscriptions "%s" and "%s" would both read their address and secret from %s_URL and %s_SECRET: rename one of them.', $named[$variable], $name, $variable, $variable));
            }

            $named[$variable] = $name;
            $subscriptions[$name] = ['url' => '%env('.$variable.'_URL)%', 'secret' => '%env('.$variable.'_SECRET)%', ...$webhook];
        }

        $configuration = ['verbs' => $declared['verbs'], 'rules' => $declared['rules']];

        if ([] !== $subscriptions) {
            $configuration['webhooks'] = ['subscriptions' => $subscriptions];
        }

        return Yaml::dump(['tilttek_activity' => $configuration], \PHP_INT_MAX, 4, Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE | Yaml::DUMP_NULL_AS_TILDE);
    }

    /**
     * What the other configuration declares differently, one line each; empty when they declare the same.
     *
     * @return list<string>
     */
    public function differences(self $other): array
    {
        $mine = $this->verbs->toArray();
        $theirs = $other->verbs->toArray();
        $lines = [];

        foreach (array_diff($theirs['verbs'], $mine['verbs']) as $verb) {
            $lines[] = \sprintf('The verb "%s" is declared there only.', $verb);
        }

        foreach (array_diff($mine['verbs'], $theirs['verbs']) as $verb) {
            $lines[] = \sprintf('The verb "%s" is declared here only.', $verb);
        }

        foreach ($this->compared($mine['rules'], $theirs['rules']) as $pattern => $where) {
            $lines[] = \sprintf('The rule of "%s" %s.', $pattern, $where);
        }

        foreach ($this->compared($this->webhooks, $other->webhooks) as $name => $where) {
            if (!isset($this->webhooks[$name], $other->webhooks[$name])) {
                $lines[] = \sprintf('The subscription "%s" %s.', $name, $where);

                continue;
            }

            [$here, $there] = [$this->webhooks[$name], $other->webhooks[$name]];

            if ($here['consent'] !== $there['consent']) {
                $lines[] = \sprintf('The subscription "%s" asks for the members\' consent %s.', $name, $here['consent'] ? 'here, not there' : 'there, not here');
            }

            if ($here['verbs'] !== $there['verbs']) {
                $lines[] = \sprintf('The subscription "%s" receives other verbs there.', $name);
            }
        }

        return $lines;
    }

    /**
     * @template T
     *
     * @param array<string, T> $mine
     * @param array<string, T> $theirs
     *
     * @return array<string, string>
     */
    private function compared(array $mine, array $theirs): array
    {
        $compared = [];

        foreach ($theirs + $mine as $name => $value) {
            $compared[$name] = match (true) {
                !\array_key_exists($name, $mine) => 'is there only',
                !\array_key_exists($name, $theirs) => 'is here only',
                $mine[$name] !== $value => 'differs',
                default => null,
            };
        }

        $compared = array_filter($compared, static fn (?string $where): bool => null !== $where);
        ksort($compared, \SORT_STRING);

        return $compared;
    }

    /**
     * @return list<string>
     */
    private static function patterns(mixed $patterns, string $what): array
    {
        if (!\is_array($patterns) || !array_is_list($patterns)) {
            throw new InvalidArgumentException(\sprintf('The configuration\'s "%s" is a list of verb patterns.', $what));
        }

        $read = [];

        foreach ($patterns as $pattern) {
            if (!\is_string($pattern)) {
                throw new InvalidArgumentException(\sprintf('The configuration\'s "%s" is a list of verb patterns.', $what));
            }

            $read[] = $pattern;
        }

        return $read;
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function rules(mixed $rules): array
    {
        if (!\is_array($rules) || ([] !== $rules && array_is_list($rules)) || !array_all($rules, static fn (mixed $rule): bool => \is_array($rule))) {
            throw new InvalidArgumentException('The configuration\'s "rules" are the settings of each rule, by verb pattern.');
        }

        /** @var array<array-key, array<array-key, mixed>> $rules */
        return $rules;
    }

    /**
     * @return array<string, array{verbs: list<string>, consent: bool}>
     */
    private static function webhooks(mixed $webhooks): array
    {
        if (!\is_array($webhooks) || ([] !== $webhooks && array_is_list($webhooks))) {
            throw new InvalidArgumentException('The configuration\'s "webhooks" are the subscriptions by name.');
        }

        $read = [];

        foreach ($webhooks as $name => $webhook) {
            $name = (string) $name;

            if (!\is_array($webhook) || [] !== array_diff(array_keys($webhook), ['verbs', 'consent']) || !\is_bool($webhook['consent'] ?? null)) {
                throw new InvalidArgumentException(\sprintf('The subscription "%s" holds its "verbs" and its "consent", a boolean.', $name));
            }

            // The same checks as the bundle's configuration, with a placeholder for what stays with each site.
            $subscription = new WebhookSubscription($name, 'https://receiver.invalid/', 'secret', self::patterns($webhook['verbs'] ?? null, $name.'.verbs'), $webhook['consent']);
            $read[$name] = ['verbs' => $subscription->verbs->toArray()['verbs'], 'consent' => $webhook['consent']];
        }

        return $read;
    }
}
