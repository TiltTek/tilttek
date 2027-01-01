<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Profile;
use Tilttek\Badges\Store\ProfileStore;
use Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken;
use UnexpectedValueException;

/**
 * The profiles in `tilttek_badges_profile`, through a DBAL connection: one row per member who shows a badge, the badges
 * shown and the showcase as JSON lists. A change locks the row, so that two gestures at the same moment follow each
 * other.
 */
final readonly class DbalProfileStore implements ProfileStore
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function get(ResourceReference $member): Profile
    {
        return $this->read($member) ?? new Profile($member);
    }

    #[Override]
    public function save(Profile $profile): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($profile): void {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', BadgesTables::PROFILES, Rows::same('member')), [$profile->member->toString(), $profile->member->toString()]);

            if ($profile->isEmpty()) {
                return;
            }

            Rows::assertFree($connection, BadgesTables::PROFILES, 'member = ?', [$profile->member->toString()]);
            $connection->executeStatement(
                \sprintf('INSERT INTO %s (member, shown, featured, title) VALUES (?, ?, ?, ?)', BadgesTables::PROFILES),
                [$profile->member->toString(), $profile->shown, $profile->featured, $profile->title],
                [ParameterType::STRING, Types::JSON, Types::JSON, ParameterType::STRING],
            );
        });
    }

    #[Override]
    public function update(ResourceReference $member, callable $change): Profile
    {
        return $this->connection->transactional(function (Connection $connection) use ($member, $change): Profile {
            $platform = $connection->getDatabasePlatform();
            $connection->executeStatement(
                Rows::taking($platform, BadgesTables::PROFILES.' (member, shown, featured, title) VALUES (?, ?, ?, NULL)', 'member', BadgesTables::PROFILES, 'title'),
                [$member->toString(), [], []],
                [ParameterType::STRING, Types::JSON, Types::JSON],
            );

            // Inside a transaction of the application, a plain reading on MySQL would give the profile of its start.
            $current = $this->read($member, $platform instanceof SQLitePlatform ? '' : ' FOR UPDATE');
            $profile = $change($current ?? new Profile($member));

            if ($profile->isEmpty()) {
                $this->erase($member);

                return $profile;
            }

            if (!$current instanceof Profile) {
                throw new IdentifierTaken();
            }

            $connection->executeStatement(
                \sprintf('UPDATE %s SET shown = ?, featured = ?, title = ? WHERE %s', BadgesTables::PROFILES, Rows::same('member')),
                [$profile->shown, $profile->featured, $profile->title, $member->toString(), $member->toString()],
                [Types::JSON, Types::JSON, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING],
            );

            return $profile;
        });
    }

    #[Override]
    public function erase(ResourceReference $member): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', BadgesTables::PROFILES, Rows::same('member')), [$member->toString(), $member->toString()]);
    }

    private function read(ResourceReference $member, string $lock = ''): ?Profile
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT shown, featured, title FROM %s WHERE %s%s', BadgesTables::PROFILES, Rows::same('member'), $lock), [$member->toString(), $member->toString()]);

        return false === $row ? null : new Profile($member, $this->codes($row['shown']), $this->codes($row['featured']), null === $row['title'] ? null : Rows::text($row['title']));
    }

    /**
     * @return list<string>
     */
    private function codes(mixed $json): array
    {
        $codes = json_decode(Rows::text($json), true, flags: \JSON_THROW_ON_ERROR);

        if (!\is_array($codes)) {
            throw new UnexpectedValueException('A profile column holds a list of badge codes.');
        }

        $list = [];

        foreach ($codes as $code) {
            if (!\is_string($code)) {
                throw new UnexpectedValueException('A profile column holds a list of badge codes.');
            }

            $list[] = $code;
        }

        return $list;
    }
}
