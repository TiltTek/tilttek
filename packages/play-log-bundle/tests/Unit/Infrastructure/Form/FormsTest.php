<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Form;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Infrastructure\Form\Checks;
use Tilttek\PlayLogBundle\Infrastructure\Form\PlayData;
use Tilttek\PlayLogBundle\Infrastructure\Form\PlayType;
use Tilttek\PlayLogBundle\Infrastructure\Form\SeatData;
use Tilttek\PlayLogBundle\Infrastructure\Form\SeatType;

#[CoversClass(Checks::class)]
#[CoversClass(PlayData::class)]
#[CoversClass(PlayType::class)]
#[CoversClass(SeatData::class)]
#[CoversClass(SeatType::class)]
final class FormsTest extends TestCase
{
    use ClockSensitiveTrait;

    private const array PLAYERS = ['ada' => 'You', 'bob' => 'Bob'];

    private FormFactoryInterface $forms;

    private string $zone = 'UTC';

    #[Override]
    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');
        self::mockTime('2027-03-15 17:00:00 UTC');

        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters, ?string $domain): string => $domain.':'.$id);
        $this->forms = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()))
            ->addType(new SeatType($translator))
            ->getFormFactory();
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->zone);
    }

    public function testAPlayIsLoggedFromItsForm(): void
    {
        $form = $this->sent([
            'seats' => [['who' => 'ada', 'score' => '40', 'winner' => '1'], ['who' => ''], ['who' => '-', 'score' => '-3'], ['who' => 'bob']],
            'playedAt' => '2027-03-10T19:30',
            'minutes' => '45',
            'place' => ' At the club ',
            'group' => 'club',
            'key' => 'abc',
            'version' => '4',
        ]);
        self::assertSame([], $this->refused($form));
        $data = $form->getData();
        $play = $data->play('one', 'azul', 'ada', 3);

        self::assertEquals([new Seat('ada', 40, true), new Seat(null, -3), new Seat('bob')], $play->seats);
        self::assertSame(['one', 'azul', 'ada', 3, Result::Competitive, 45, 'club', 'At the club'], [$play->id, $play->game, $play->recordedBy, $play->version, $play->result, $play->minutes, $play->group, $play->place]);
        self::assertSame('2027-03-11T00:30:00Z', $play->playedAt?->format('Y-m-d\TH:i:s\Z'));
        self::assertSame(Result::CooperativeWin, $this->sent(['result' => 'cooperative-win'])->getData()->play('one', 'azul', 'ada')->result);
        self::assertSame(['abc', '4', 0], [$data->key, $data->version, $data->play('one', 'azul', 'ada')->version]);
        self::assertSame(Result::Competitive, PlayData::by('ada')->play('one', 'azul', 'ada')->result);
    }

    public function testANewPlayStartsWithWhoLogsItAndThreeEmptyLines(): void
    {
        $data = PlayData::by('ada');

        self::assertEquals([new SeatData('ada'), new SeatData(), new SeatData(), new SeatData()], $data->seats);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', (string) $data->key);
        self::assertSame([Result::Competitive, null, null], [$data->result, $data->version, $data->playedAt]);
        self::assertSame([true, false, false], [new SeatData()->isEmpty(), new SeatData('-')->isEmpty(), new SeatData('ada')->isEmpty()]);

        self::assertFalse(new SeatData()->winner);

        $data->result = null;
        self::assertSame(Result::Competitive, $data->play('one', 'azul', 'ada')->result);
    }

    public function testLinesAreAddedAsFarAsAPlayHasSeats(): void
    {
        $data = new PlayData();
        $data->seats = [5 => new SeatData('ada')];

        $longer = $data->withLines(4);

        self::assertSame([[5], [0, 1, 2, 3, 4]], [array_keys($data->seats), array_keys($longer->seats)]);
        self::assertCount(100, $data->withLines(120)->seats);
        self::assertCount(100, $data->withLines(120)->withLines(4)->seats);
    }

    public function testAPlayGoesThroughItsFormUnchanged(): void
    {
        $play = new Play('one', 'azul', 'ada', [new Seat('ada', 40, true), new Seat(null, 3), new Seat('bob')], Result::Competitive, new DateTimeImmutable('2027-03-10 19:30'), 45, 'club', 'Here', 7);
        $data = PlayData::of($play);

        self::assertSame(['7', null, 'UTC'], [$data->version, $data->key, $data->playedAt?->getTimezone()->getName()]);
        self::assertEquals($play, $data->play('one', 'azul', 'ada', 7));
        self::assertNull(PlayData::of(new Play('one', 'azul', 'ada', [new Seat()]))->playedAt);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function moments(): iterable
    {
        yield 'an evening' => ['2027-03-10 19:00:00 America/Toronto', '2027-03-10T19:00', '2027-03-11T00:00:00Z'];
        yield 'with its seconds' => ['2027-03-10 19:00:42 America/Toronto', '2027-03-10T19:00', '2027-03-11T00:00:42Z'];
        yield 'the first of two hours' => ['2026-11-01T05:30:00Z', '2026-11-01T01:30', '2026-11-01T05:30:00Z'];
        yield 'the second of two hours' => ['2026-11-01T06:30:00Z', '2026-11-01T01:30', '2026-11-01T06:30:00Z'];
    }

    #[DataProvider('moments')]
    public function testSavingWithoutAChangeKeepsTheMoment(string $moment, string $shown, string $kept): void
    {
        $play = new Play('one', 'azul', 'ada', [new Seat('ada')], Result::Competitive, new DateTimeImmutable($moment));
        $form = $this->form(PlayData::of($play));
        self::assertSame($shown, $form->createView()->children['playedAt']->vars['value']);

        $form->submit(['result' => 'competitive', 'playedAt' => $shown, 'seats' => [['who' => 'ada']]]);
        self::assertTrue($form->isValid());
        self::assertSame($kept, $form->getData()->keeping($play->playedAt)->playedAt?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'));
    }

    public function testAnotherMomentReplacesTheOneKept(): void
    {
        $kept = new DateTimeImmutable('2027-03-10 19:00:42');
        $data = new PlayData();

        self::assertNull($data->keeping($kept)->playedAt);
        self::assertNull($data->keeping(null)->playedAt);
        $data->playedAt = new DateTimeImmutable('2027-03-10 19:01');
        self::assertEquals(new DateTimeImmutable('2027-03-10 19:01'), $data->keeping($kept)->playedAt);
        self::assertEquals(new DateTimeImmutable('2027-03-10 19:01'), $data->keeping(null)->playedAt);
        $data->playedAt = new DateTimeImmutable('2027-03-10 19:00');
        self::assertSame($kept, $data->keeping($kept)->playedAt);
        self::assertNotSame($kept, $data->playedAt);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function mistakes(): iterable
    {
        yield 'no result' => [['result' => ''], ['result: This value should not be null.']];
        yield 'an unknown result' => [['result' => 'gone'], ['result: The selected choice is invalid.']];
        yield 'nobody' => [['seats' => [['who' => '']]], ['seats: invalid.seats']];
        yield 'no line' => [['seats' => []], ['seats: invalid.seats']];
        yield 'a hundred players' => [['seats' => array_fill(0, 100, ['who' => '-'])], []];
        yield 'one more' => [['seats' => array_fill(0, 101, ['who' => '-'])], ['seats: invalid.seats']];
        yield 'ten thousand' => [['seats' => array_fill(0, 10_000, ['who' => '-'])], ['seats: invalid.seats']];
        yield 'a member twice' => [['seats' => [['who' => 'bob'], ['who' => '-'], ['who' => '-'], ['who' => 'bob']]], ['seats[3].who: invalid.twice']];
        yield 'a score of nobody' => [['seats' => [['who' => 'ada'], ['who' => '', 'score' => '0']]], ['seats[1].who: invalid.nobody']];
        yield 'a win of nobody, then a player' => [['seats' => [['who' => '', 'winner' => '1'], ['who' => 'ada']]], ['seats[0].who: invalid.nobody']];
        yield 'a winner of a game played together' => [['result' => 'cooperative-win', 'seats' => [['who' => '-', 'winner' => '1'], ['who' => 'ada', 'winner' => '1']]], ['seats[0].winner: invalid.winner', 'seats[1].winner: invalid.winner']];
        yield 'a stranger' => [['seats' => [['who' => 'zed']]], ['seats[0].who: The selected choice is invalid.']];
        yield 'the highest score' => [['seats' => [['who' => 'ada', 'score' => (string) Seat::MAX_SCORE], ['who' => 'bob', 'score' => (string) -Seat::MAX_SCORE]]], []];
        yield 'scores out of their bounds' => [['seats' => [['who' => 'ada', 'score' => (string) (Seat::MAX_SCORE + 1)], ['who' => 'bob', 'score' => (string) (-Seat::MAX_SCORE - 1)]]], ['seats[0].score: This value should be between -'.Seat::MAX_SCORE.' and '.Seat::MAX_SCORE.'.', 'seats[1].score: This value should be between -'.Seat::MAX_SCORE.' and '.Seat::MAX_SCORE.'.']];
        yield 'the lengths' => [['minutes' => '1'], []];
        yield 'the longest' => [['minutes' => (string) Play::MAX_MINUTES], []];
        yield 'no time at all' => [['minutes' => '0'], ['minutes: This value should be between 1 and '.Play::MAX_MINUTES.'.']];
        yield 'too long' => [['minutes' => (string) (Play::MAX_MINUTES + 1)], ['minutes: This value should be between 1 and '.Play::MAX_MINUTES.'.']];
        yield 'a day ahead' => [['playedAt' => '2027-03-16T13:00'], []];
        yield 'more than a day ahead' => [['playedAt' => '2027-03-16T13:01'], ['playedAt: invalid.future']];
        yield 'the first year' => [['playedAt' => '1900-01-01T00:00'], []];
        yield 'before it' => [['playedAt' => '1899-12-31T23:59'], ['playedAt: This value should be Jan 1, 1900, 12:00 AM or more.']];
        yield 'a place of 120 characters' => [['place' => str_repeat('é', 120)], []];
        yield 'one character more' => [['place' => str_repeat('é', 121)], ['place: This value is too long. It should have 120 characters or less.']];
        yield 'a control character' => [['place' => "Here\x07there"], ['place: invalid.place']];
        yield 'a direction turned over' => [['place' => "Here\u{202E}there"], ['place: invalid.place']];
        yield 'a group of others' => [['group' => 'others'], ['group: The selected choice is invalid.']];
    }

    /**
     * @param array<string, mixed> $typed
     * @param list<string>         $refused
     */
    #[DataProvider('mistakes')]
    public function testAMistakeIsSaidOnceOnItsField(array $typed, array $refused): void
    {
        self::assertSame($refused, $this->refused($this->sent($typed)));
    }

    public function testNoMoreLinesAreBuiltThanItTakesToRefuseThem(): void
    {
        $form = $this->sent(['seats' => array_fill(0, 10_000, ['who' => '-'])]);
        self::assertCount(101, $form->get('seats'));
        self::assertCount(1, $form->get('seats')->getErrors());
        self::assertCount(0, $form->getErrors());

        self::assertSame(['0', '1'], array_map(strval(...), array_keys($this->form(new PlayData())->submit(['seats' => ['x' => ['who' => 'ada'], '7' => ['who' => 'bob']]])->get('seats')->all())));
        self::assertSame(['seats: invalid.seats'], $this->refused($this->form(new PlayData())->submit(['result' => 'competitive'])));
        self::assertNotSame([], $this->refused($this->form(new PlayData())->submit(['result' => 'competitive', 'seats' => 'ada'])));
        self::assertFalse($this->form(PlayData::by('ada'))->submit('ada')->isValid());
    }

    public function testTheCheckOfAPlayIsOneOfItsMethods(): void
    {
        $builder = self::createStub(ConstraintViolationBuilderInterface::class);
        $builder->method('atPath')->willReturnSelf();
        $builder->method('setTranslationDomain')->willReturnSelf();

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::once())->method('buildViolation')->with('invalid.seats')->willReturn($builder);
        new PlayData()->validate($context);
    }

    public function testAPlaceThatIsNoTextIsRefused(): void
    {
        $violations = Validation::createValidator()->validate(5, Checks::place());

        self::assertCount(1, $violations);
        self::assertSame('invalid.place', $violations->get(0)->getMessage());
        self::assertCount(0, Validation::createValidator()->validate(null, Checks::place()));
    }

    public function testEachRefusalIsSaidInTheDomainOfTheBundle(): void
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters, ?string $domain): string => $domain.':'.$id);
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->setTranslator($translator)->getValidator();

        self::assertSame('tilttek_play_log:invalid.seats', $validator->validate(new PlayData())->get(0)->getMessage());
        self::assertSame('tilttek_play_log:invalid.place', $validator->validate("\x07", Checks::place())->get(0)->getMessage());
    }

    public function testTheNamesAreThoseOfTheMembersAndTheGroups(): void
    {
        $view = $this->form(PlayData::by('ada'))->createView();
        $labels = static fn (mixed $choices): array => array_map(static fn (mixed $choice): array => $choice instanceof ChoiceView ? [$choice->value, $choice->label] : [], array_values((array) $choices));

        $who = $view->children['seats']->children[0]->children['who']->vars;
        self::assertSame([['-', 'tilttek_play_log:seat.guest'], ['ada', 'You'], ['bob', 'Bob']], $labels($who['choices']));
        self::assertSame([['club', 'The Club']], $labels($view->children['group']->vars['choices']));
        self::assertSame([['competitive', 'results.competitive'], ['cooperative-win', 'results.cooperative-win'], ['cooperative-loss', 'results.cooperative-loss'], ['unfinished', 'results.unfinished']], $labels($view->children['result']->vars['choices']));
        self::assertSame([false, false, 'seat.nobody', 'play.no_group'], [$who['choice_translation_domain'], $view->children['group']->vars['choice_translation_domain'], $who['placeholder'], $view->children['group']->vars['placeholder']]);
        self::assertArrayNotHasKey('group', $this->forms->create(PlayType::class, new PlayData(), ['players' => self::PLAYERS])->all());
    }

    public function testEveryFieldIsNamedAndSaysWhetherItIsAsked(): void
    {
        $view = $this->form(PlayData::by('ada'))->createView();
        $said = static fn (string $name, Closure $of): array => [$of($name)->vars['label'], $of($name)->vars['help'] ?? null, $of($name)->vars['required'], $of($name)->vars['translation_domain']];
        $field = static fn (string $name): mixed => $view->children[$name];
        $seat = static fn (string $name): mixed => $view->children['seats']->children[0]->children[$name];

        self::assertSame([
            ['play.result', null, true, 'tilttek_play_log'],
            ['play.seats', 'play.seats_help', true, 'tilttek_play_log'],
            ['play.played_at', 'play.played_at_help', false, 'tilttek_play_log'],
            ['play.minutes', null, false, 'tilttek_play_log'],
            ['play.place', 'play.place_help', false, 'tilttek_play_log'],
            ['play.group', 'play.group_help', false, 'tilttek_play_log'],
        ], array_map(static fn (string $name): array => $said($name, $field), ['result', 'seats', 'playedAt', 'minutes', 'place', 'group']));
        self::assertSame([['seat.who', null, false, 'tilttek_play_log'], ['seat.score', null, false, 'tilttek_play_log'], ['seat.winner', null, false, 'tilttek_play_log']], array_map(static fn (string $name): array => $said($name, $seat), ['who', 'score', 'winner']));
        self::assertFalse($view->children['seats']->children[0]->vars['label']);
        self::assertSame([['min' => 1, 'max' => Play::MAX_MINUTES], ['maxlength' => 120], 'datetime-local', false], [$view->children['minutes']->vars['attr'], $view->children['place']->vars['attr'], $view->children['playedAt']->vars['type'], isset($view->children['seats']->vars['prototype'])]);
        self::assertSame('tilttek_play_log_play', $this->form(new PlayData())->getConfig()->getOption('csrf_token_id'));
    }

    public function testTheOptionsAreNames(): void
    {
        foreach ([[PlayType::class, ['players' => [5]]], [PlayType::class, ['groups' => 'club']], [SeatType::class, ['players' => [null]]]] as [$type, $options]) {
            try {
                $this->forms->create($type, null, $options);
                self::fail('A name is a text.');
            } catch (InvalidOptionsException $refused) {
                self::assertStringContainsString('string[]', $refused->getMessage());
            }
        }

        self::assertSame([PlayData::class, SeatData::class], [$this->forms->create(PlayType::class)->getConfig()->getDataClass(), $this->forms->create(SeatType::class)->getConfig()->getDataClass()]);
        self::assertSame([], $this->forms->create(SeatType::class)->getConfig()->getOption('players'));
        self::assertSame([], $this->forms->create(PlayType::class)->getConfig()->getOption('groups'));
    }

    public function testValuesOutOfAForm(): void
    {
        $this->expectException(InvalidPlay::class);

        new PlayData()->play('one', 'azul', 'ada');
    }

    /**
     * @return FormInterface<PlayData>
     */
    private function form(PlayData $data): FormInterface
    {
        return $this->forms->create(PlayType::class, $data, ['players' => self::PLAYERS, 'groups' => ['club' => 'The Club']]);
    }

    /**
     * @param array<string, mixed> $typed
     *
     * @return FormInterface<PlayData>
     */
    private function sent(array $typed): FormInterface
    {
        return $this->form(PlayData::by('ada'))->submit($typed + ['result' => 'competitive', 'seats' => [['who' => 'ada']]]);
    }

    /**
     * @param FormInterface<PlayData> $form
     *
     * @return list<string> the path of each field refused, with its message
     */
    private function refused(FormInterface $form): array
    {
        $refused = [];

        foreach ($form->getErrors(true) as $error) {
            $path = '';

            for ($field = $error->getOrigin(); $field instanceof FormInterface && !$field->isRoot(); $field = $field->getParent()) {
                $path = !$field->getParent() instanceof FormInterface || $field->getParent()->isRoot() ? $field->getName().$path : (is_numeric($field->getName()) ? '['.$field->getName().']' : '.'.$field->getName()).$path;
            }

            $refused[] = $path.': '.str_replace("\u{202F}", ' ', $error->getMessage());
        }

        return $refused;
    }
}
