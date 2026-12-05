<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;

#[CoversClass(InMemoryRulesQuizCatalog::class)]
final class InMemoryRulesQuizCatalogTest extends TestCase
{
    public function testItFindsAQuizByItsIdentifier(): void
    {
        $safety = Quizzes::safety();
        $catalog = new InMemoryRulesQuizCatalog($safety);

        self::assertSame($safety, $catalog->find('safety'));
        self::assertNull($catalog->find('combat'));
        self::assertNull(new InMemoryRulesQuizCatalog()->find('safety'));
    }

    public function testItRefusesAQuizTwice(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The catalog holds the rules quiz "safety" twice.');

        new InMemoryRulesQuizCatalog(Quizzes::safety(), Quizzes::safety('2028'));
    }

    public function testItReadsQuizzesFromAConfiguration(): void
    {
        $question = ['topic' => 'combat', 'prompt' => 'Fighting after dark?', 'truth' => false, 'explanation' => 'No.'];
        $catalog = InMemoryRulesQuizCatalog::fromArray([
            'summer' => ['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => $question]],
            2027 => ['rules_version' => '2', 'draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => $question]],
        ]);

        self::assertInstanceOf(RulesQuiz::class, $catalog->find('summer'));
        self::assertSame('1', $catalog->find('summer')->rulesVersion);
        self::assertSame('2027', $catalog->find('2027')?->id);
    }

    public function testItRefusesAQuizThatIsNotAListOfKeys(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The rules quiz "summer" is not a list of keys.');

        InMemoryRulesQuizCatalog::fromArray(['summer' => 'safety']);
    }
}
