<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Quests\Store\InvitationStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalInvitationStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\QuestsBundle\Tests\Unit\Infrastructure\Database;

#[CoversClass(DbalInvitationStore::class)]
#[CoversClass(Rows::class)]
final class DbalInvitationStoreTest extends InvitationStoreTestCase
{
    protected function store(): InvitationStore
    {
        return new DbalInvitationStore(Database::connection());
    }
}
