<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit\Fixture;

use DateTimeImmutable;
use LogicException;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Sticker;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

/**
 * A small story exported by its game master, and the ways to falsify the file.
 */
final class Exports
{
    /**
     * Nine changes on the same evening: the king scarred, the city destroyed, which opens "fall", then "found"; a week
     * started; "end" opened by hand. The gate stays locked and "thaw" sealed.
     *
     * @return array<array-key, mixed>
     */
    public static function story(): array
    {
        $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());

        foreach (['city' => true, 'king' => true, 'tomb' => false, 'crown' => false, 'cult' => false, 'gate' => false] as $id => $unlocked) {
            $campaign->addElement(new Element($id, 'c', 'thing', ucfirst($id), $unlocked));
        }

        $campaign->addEnvelope(new Envelope('fall', 'c', 'Open when the city falls', Condition::destroyed('city'), 'Ash.', ['tomb', 'crown']));
        $campaign->addEnvelope(new Envelope('found', 'c', 'Open when the crown is found', Condition::unlocked('crown')));
        $campaign->addEnvelope(new Envelope('end', 'c', 'Open at the end', Condition::manual(), 'The end.', ['cult']));
        $campaign->addEnvelope(new Envelope('thaw', 'c', 'Open in week 5', Condition::allOf(Condition::week(5), Condition::marked('king', 'scarred'))));

        $at = new DateTimeImmutable('2026-12-08 20:00:00.250 UTC');
        $campaign->mark('king', new Sticker('scarred', 'Siege'), new Occasion($at, 'member-gm', 'session-9'));
        $campaign->destroy('city', new Occasion($at, 'member-gm', 'session-9', 'The siege.'));
        $campaign->startNextWeek('c', new Occasion($at, 'member-gm', 'session-9'));
        $campaign->open('end', new Occasion($at, 'member-gm', 'session-9', 'Finale.'));

        return self::decoded($campaign, 'c');
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function decoded(LegacyCampaign $campaign, string $id, Perspective $perspective = Perspective::GameMaster): array
    {
        $decoded = json_decode(self::json($campaign, $id, $perspective), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($decoded) ? $decoded : throw new LogicException('An export is an object.');
    }

    public static function json(LegacyCampaign $campaign, string $id, Perspective $perspective = Perspective::GameMaster): string
    {
        return json_encode($campaign->export($id, $perspective), \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<array-key, mixed> $data
     * @param string                  $path keys joined by dots, as the refusals write them
     *
     * @return array<array-key, mixed>
     */
    public static function with(array $data, string $path, mixed $value): array
    {
        $keys = explode('.', $path, 2);
        $key = $keys[0];
        $rest = $keys[1] ?? null;

        if (null === $rest) {
            $data[$key] = $value;

            return $data;
        }

        $inner = $data[$key] ?? null;
        $data[$key] = self::with(\is_array($inner) ? $inner : throw new LogicException('No such path: '.$path), $rest, $value);

        return $data;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    public static function without(array $data, string $path): array
    {
        $keys = explode('.', $path, 2);
        $key = $keys[0];
        $rest = $keys[1] ?? null;

        if (null === $rest) {
            unset($data[$key]);

            return $data;
        }

        $inner = $data[$key] ?? null;
        $data[$key] = self::without(\is_array($inner) ? $inner : throw new LogicException('No such path: '.$path), $rest);

        return $data;
    }
}
