<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit\Application;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Tilttek\RandomCharacter\Event\CharacterRolled;
use Tilttek\RandomCharacterBundle\Application\DispatchedRolls;

#[CoversClass(DispatchedRolls::class)]
final class DispatchedRollsTest extends TestCase
{
    public function testARollGoesToTheDispatcher(): void
    {
        $event = new CharacterRolled('lanterns.wanderer', 'lanterns', false);
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->expects(self::once())->method('dispatch')->with($event)->willReturn($event);

        new DispatchedRolls($events)->notify($event);
    }

    public function testAListenerThatFailsStopsNothingWithoutALogger(): void
    {
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->expects(self::once())->method('dispatch')->willThrowException(new RuntimeException('The listener failed.'));

        new DispatchedRolls($events)->notify(new CharacterRolled('lanterns.wanderer', 'lanterns', false));
    }

    public function testAListenerThatFailsIsLogged(): void
    {
        $failure = new RuntimeException('The listener failed.');
        $events = self::createStub(EventDispatcherInterface::class);
        $events->method('dispatch')->willThrowException($failure);
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string, array<array-key, mixed>}> */
            public array $lines = [];

            /**
             * @param array<array-key, mixed> $context
             */
            #[Override]
            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                $this->lines[] = [$level, (string) $message, $context];
            }
        };

        new DispatchedRolls($events, $logger)->notify(new CharacterRolled('lanterns.wanderer', 'lanterns', false));

        self::assertSame([['error', 'A listener of the roll of a character by the rules {rules} failed.', ['rules' => 'lanterns.wanderer', 'exception' => $failure]]], $logger->lines);
    }
}
