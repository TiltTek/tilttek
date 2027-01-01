<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure\Store;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Badges\Profile;
use Tilttek\Badges\Store\ProfileStore;

/**
 * The contract of a `ProfileStore`, which every implementation passes.
 */
abstract class ProfileStoreTestCase extends TestCase
{
    public function testAProfileIsKeptAndReplaced(): void
    {
        $store = $this->store();
        $member = ResourceReference::of('member', '1');

        $empty = $store->get($member);
        self::assertTrue($empty->isEmpty());
        self::assertTrue($empty->member->equals($member));

        $store->save(new Profile($member, ['gold', 'silver', 'bronze'], ['bronze', 'gold'], 'silver'));
        $store->save(new Profile(ResourceReference::of('member', '2'), ['gold']));

        $profile = $store->get($member);
        self::assertSame([['gold', 'silver', 'bronze'], ['bronze', 'gold'], 'silver'], [$profile->shown, $profile->featured, $profile->title]);
        self::assertTrue($profile->member->equals($member));

        $store->save(new Profile($member, ['gold']));
        $profile = $store->get($member);
        self::assertSame([['gold'], [], null], [$profile->shown, $profile->featured, $profile->title]);
        self::assertSame(['gold'], $store->get(ResourceReference::of('member', '2'))->shown);
    }

    public function testAnEmptyProfileIsRemoved(): void
    {
        $store = $this->store();
        $member = ResourceReference::of('member', '1');
        $store->save(new Profile($member, ['gold']));
        $store->save(new Profile($member));

        self::assertTrue($store->get($member)->isEmpty());
        self::assertFalse($store->erase($member));
        $store->save(new Profile($member));
        self::assertFalse($store->erase($member));
    }

    public function testAProfileIsChangedInOneStep(): void
    {
        $store = $this->store();
        $member = ResourceReference::of('member', '1');
        $other = ResourceReference::of('member', '2');
        $store->save(new Profile($other, ['bronze']));

        $created = $store->update($member, static fn (Profile $profile): Profile => $profile->show('gold')->entitle('silver')->feature(['gold']));
        self::assertSame([['gold', 'silver'], ['gold'], 'silver'], [$created->shown, $created->featured, $created->title]);
        self::assertEquals($created, $store->get($member));

        $changed = $store->update($member, static fn (Profile $profile): Profile => $profile->hide('silver'));
        self::assertSame([['gold'], ['gold'], null], [$changed->shown, $changed->featured, $changed->title]);
        self::assertEquals($changed, $store->get($member));
        self::assertEquals($changed, $store->update($member, static fn (Profile $profile): Profile => $profile));

        self::assertTrue($store->update($member, static fn (Profile $profile): Profile => $profile->hide('gold'))->isEmpty());
        self::assertFalse($store->erase($member));
        self::assertTrue($store->update($member, static fn (Profile $profile): Profile => $profile->hide('gold'))->isEmpty());
        self::assertFalse($store->erase($member));
        self::assertSame(['bronze'], $store->get($other)->shown);
    }

    public function testAChangeThatFailsLeavesTheProfileAsItWas(): void
    {
        $store = $this->store();
        $failure = new RuntimeException('No.');

        foreach ([ResourceReference::of('member', '1'), ResourceReference::of('member', '2')] as $index => $member) {
            if (0 === $index) {
                $store->save(new Profile($member, ['gold']));
            }

            try {
                $store->update($member, static fn (): Profile => throw $failure);
                self::fail('The change did not fail.');
            } catch (RuntimeException $thrown) {
                self::assertSame($failure, $thrown);
            }

            self::assertSame(0 === $index, $store->erase($member));
        }
    }

    public function testAProfileIsErased(): void
    {
        $store = $this->store();
        $member = ResourceReference::of('member', '1');
        $store->save(new Profile($member, ['gold']));
        $store->save(new Profile(ResourceReference::of('member', '2'), ['gold']));

        self::assertTrue($store->erase($member));
        self::assertTrue($store->get($member)->isEmpty());
        self::assertFalse($store->erase($member));
        self::assertFalse($store->get(ResourceReference::of('member', '2'))->isEmpty());
    }

    abstract protected function store(): ProfileStore;
}
