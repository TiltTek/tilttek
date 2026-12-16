<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Exception\InvalidProgression;

/**
 * The stored form of the drafts of a character, in plain values a JSON column keeps; the catalog and the subject come
 * from the game, not from the form, so that a stored form never changes what a purchase costs.
 *
 * ```
 * ['version' => 1, 'applied' => ['sword' => 2], 'application' => ['draft' => 'duelist', 'version' => 3,
 *  'by' => 'user:42', 'at' => '2026-12-16T20:00:00+00:00'] | null,
 *  'drafts' => [['name' => 'healer', 'label' => 'Healer', 'version' => 1, 'ranks' => ['herbs' => 1],
 *  'savedAt' => '2026-12-16T19:00:00+00:00', 'trialBudget' => null]]]
 * ```
 */
final readonly class DraftsCodec
{
    public const int VERSION = 1;

    /**
     * @return array{version: int, applied: array<string, int>, application: ?array{draft: string, version: int, by: string, at: string}, drafts: list<array{name: string, label: string, version: int, ranks: array<string, int>, savedAt: string, trialBudget: ?int}>}
     */
    public function toArray(Drafts $drafts): array
    {
        $application = $drafts->application;

        return [
            'version' => self::VERSION,
            'applied' => $drafts->applied->ranks,
            'application' => $application instanceof Application ? ['draft' => $application->draft, 'version' => $application->version, 'by' => $application->by->toString(), 'at' => $application->at->format(DateTimeInterface::ATOM)] : null,
            'drafts' => array_map(static fn (Draft $draft): array => [
                'name' => $draft->name,
                'label' => $draft->label,
                'version' => $draft->version,
                'ranks' => $draft->build->ranks,
                'savedAt' => $draft->savedAt->format(DateTimeInterface::ATOM),
                'trialBudget' => $draft->trialBudget,
            ], $drafts->drafts()),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidProgression when the form is not one this version writes, or holds a value out of its shape
     */
    public function fromArray(array $data, Catalog $catalog, ResourceReference $subject): Drafts
    {
        $this->keys($data, ['version', 'applied', 'application', 'drafts'], 'drafts');

        if (self::VERSION !== $data['version']) {
            throw InvalidProgression::because(\sprintf('version: the stored form is version %d.', self::VERSION));
        }

        $application = null;

        if (null !== $data['application']) {
            $stored = $this->map($data['application'], 'application');
            $this->keys($stored, ['draft', 'version', 'by', 'at'], 'application');
            $application = new Application($this->string($stored['draft'], 'application.draft'), $this->int($stored['version'], 'application.version'), $this->reference($stored['by']), $this->moment($stored['at'], 'application.at'));
        }

        $drafts = [];

        foreach ($this->list($data['drafts'], 'drafts') as $index => $stored) {
            $place = \sprintf('drafts[%d]', $index);
            $stored = $this->map($stored, $place);
            $this->keys($stored, ['name', 'label', 'version', 'ranks', 'savedAt', 'trialBudget'], $place);
            $drafts[] = new Draft(
                $this->string($stored['name'], $place.'.name'),
                $this->string($stored['label'], $place.'.label'),
                $this->int($stored['version'], $place.'.version'),
                $this->build($stored['ranks'], $place.'.ranks'),
                $this->moment($stored['savedAt'], $place.'.savedAt'),
                null === $stored['trialBudget'] ? null : $this->int($stored['trialBudget'], $place.'.trialBudget'),
            );
        }

        return Drafts::restored($catalog, $subject, $this->build($data['applied'], 'applied'), $application, ...$drafts);
    }

    private function build(mixed $ranks, string $place): Build
    {
        $ranks = $this->map($ranks, $place);

        foreach ($ranks as $name => $rank) {
            if (!\is_string($name) || !\is_int($rank)) {
                throw InvalidProgression::because(\sprintf('%s: ranks by purchase name.', $place));
            }
        }

        /** @var array<string, int> $ranks */
        return Build::of($ranks);
    }

    /**
     * @param array<mixed> $value
     * @param list<string> $keys
     */
    private function keys(array $value, array $keys, string $place): void
    {
        $given = array_keys($value);

        if ([] !== array_diff($keys, $given) || [] !== array_diff($given, $keys)) {
            throw InvalidProgression::because(\sprintf('%s: the keys are %s.', $place, implode(', ', $keys)));
        }
    }

    /**
     * @return array<mixed>
     */
    private function map(mixed $value, string $place): array
    {
        return \is_array($value) ? $value : throw InvalidProgression::because(\sprintf('%s: a map.', $place));
    }

    /**
     * @return list<mixed>
     */
    private function list(mixed $value, string $place): array
    {
        return \is_array($value) && array_is_list($value) ? $value : throw InvalidProgression::because(\sprintf('%s: a list.', $place));
    }

    private function string(mixed $value, string $place): string
    {
        return \is_string($value) ? $value : throw InvalidProgression::because(\sprintf('%s: a text.', $place));
    }

    private function int(mixed $value, string $place): int
    {
        return \is_int($value) ? $value : throw InvalidProgression::because(\sprintf('%s: a whole number.', $place));
    }

    private function reference(mixed $value): ResourceReference
    {
        try {
            return ResourceReference::fromString($this->string($value, 'application.by'));
        } catch (InvalidArgumentException $invalidArgumentException) {
            throw $invalidArgumentException instanceof InvalidProgression ? $invalidArgumentException : InvalidProgression::because('application.by: a reference such as "user:42".');
        }
    }

    private function moment(mixed $value, string $place): DateTimeImmutable
    {
        $moment = $this->string($value, $place);
        $parsed = DateTimeImmutable::createFromFormat('!'.DateTimeInterface::ATOM, $moment);

        return false !== $parsed && $parsed->format(DateTimeInterface::ATOM) === $moment ? $parsed : throw InvalidProgression::because(\sprintf('%s: a moment such as 2026-12-16T20:00:00+00:00.', $place));
    }
}
