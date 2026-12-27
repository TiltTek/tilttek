<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Form;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\Range;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Infrastructure\Form\Checks;
use Tilttek\GameNightBundle\Infrastructure\Form\PlanData;
use Tilttek\GameNightBundle\Infrastructure\Form\PlanType;
use Tilttek\GameNightBundle\Infrastructure\Form\PlayedData;
use Tilttek\GameNightBundle\Infrastructure\Form\PlayedType;
use Tilttek\GameNightBundle\Infrastructure\Form\TableData;
use Tilttek\GameNightBundle\Infrastructure\Form\TableType;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;

#[CoversClass(Checks::class)]
#[CoversClass(PlanData::class)]
#[CoversClass(PlanType::class)]
#[CoversClass(PlayedData::class)]
#[CoversClass(PlayedType::class)]
#[CoversClass(TableData::class)]
#[CoversClass(TableType::class)]
final class FormsTest extends TestCase
{
    use ClockSensitiveTrait;

    private const array PLAN = ['startsAt' => '2027-03-20T19:00', 'endsAt' => '2027-03-20T23:00', 'venue' => 'club', 'key' => 'abc'];

    private const array PLAYED = ['table' => 'first', 'players' => ['ada', 'bob'], 'guests' => '1', 'minutes' => '45'];

    private FormFactoryInterface $forms;

    private string $zone = 'UTC';

    #[Override]
    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');
        self::mockTime('2027-03-15 17:00:00 UTC');

        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters, ?string $domain): string => $domain.':'.$id.json_encode($parameters, \JSON_THROW_ON_ERROR));
        $this->forms = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()))
            ->addType(new PlayedType($translator))
            ->getFormFactory();
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->zone);
    }

    public function testANightIsPlannedInTheTimeZoneOfTheSite(): void
    {
        $data = new PlanData();
        $form = $this->plan($data, self::PLAN);
        self::assertSame([], $this->refused($form));

        $night = $data->night('one', 'hal', [new Table('first', 4)]);
        self::assertSame(['2027-03-20T23:00:00+00:00', '2027-03-21T03:00:00+00:00'], [$night->startsAt->format('c'), $night->endsAt->format('c')]);
        self::assertSame(['one', 'club', 'hal', 'abc', 0], [$night->id, $night->venue, $night->host, $data->key, $night->version]);
        self::assertEquals([new Table('first', 4)], $night->tables);
        self::assertFalse($form->has('host'));

        self::assertSame([], $this->refused($this->plan($data, ['host' => 'ivy'] + self::PLAN, ['hal' => 'You', 'ivy' => 'Ivy'])));
        self::assertSame('ivy', $data->night('one', 'hal', [])->host);
    }

    /**
     * @return iterable<string, array{array<string, string>, list<string>}>
     */
    public static function plans(): iterable
    {
        yield 'nothing' => [['startsAt' => '', 'endsAt' => '', 'venue' => ''], ['endsAt: This value should not be null.', 'startsAt: This value should not be null.', 'venue: This value should not be null.']];
        yield 'no start' => [['startsAt' => ''], ['startsAt: This value should not be null.']];
        yield 'no end' => [['endsAt' => ''], ['endsAt: This value should not be null.']];
        yield 'now' => [['startsAt' => '2027-03-15T13:00', 'endsAt' => '2027-03-15T15:00'], ['startsAt: invalid.past']];
        yield 'in a minute' => [['startsAt' => '2027-03-15T13:01', 'endsAt' => '2027-03-15T15:00'], []];
        yield 'past, and over before it starts' => [['startsAt' => '2027-03-14T13:00', 'endsAt' => '2027-03-14T12:00'], ['endsAt: invalid.end', 'startsAt: invalid.past']];
        yield 'over as it starts' => [['endsAt' => '2027-03-20T19:00'], ['endsAt: invalid.end']];
        yield 'one minute' => [['endsAt' => '2027-03-20T19:01'], []];
        yield '24 hours' => [['endsAt' => '2027-03-21T19:00'], []];
        yield '24 hours and a minute' => [['endsAt' => '2027-03-21T19:01'], ['endsAt: invalid.end']];
        // The clocks go forward on 14 March 2027 and back on 7 November.
        yield '24 hours, 25 on the clock' => [['startsAt' => '2028-03-11T19:00', 'endsAt' => '2028-03-12T20:00'], []];
        yield '25 hours, 24 on the clock' => [['startsAt' => '2027-11-06T19:00', 'endsAt' => '2027-11-07T19:00'], ['endsAt: invalid.end']];
        yield 'too far' => [['startsAt' => '3000-01-01T19:00', 'endsAt' => '3000-01-01T20:00'], ['endsAt: This value should be Dec 31, 2999, 12:00 AM or less.', 'startsAt: This value should be Dec 31, 2999, 12:00 AM or less.']];
        yield 'no date' => [['startsAt' => 'soon'], ['startsAt: Please enter a valid date and time.']];
        yield 'another venue' => [['venue' => 'home'], ['venue: The selected choice is invalid.']];
        yield 'a host nobody may choose' => [['host' => 'ivy'], ['This form should not contain extra fields.']];
    }

    /**
     * @param array<string, string> $sent
     * @param list<string>          $refused
     */
    #[DataProvider('plans')]
    public function testAPlanIsChecked(array $sent, array $refused): void
    {
        self::assertSame($refused, $this->refused($this->plan(new PlanData(), $sent + self::PLAN)));
    }

    public function testAHostIsOneOfThoseOffered(): void
    {
        self::assertSame(['host: The selected choice is invalid.'], $this->refused($this->plan(new PlanData(), ['host' => 'ada'] + self::PLAN, ['hal' => 'You'])));
        self::assertSame(['host: This value should not be null.'], $this->refused($this->plan(new PlanData(), self::PLAN, ['hal' => 'You'])));
    }

    public function testANightHasBothItsMoments(): void
    {
        $start = new DateTimeImmutable('2027-03-20 19:00');

        $data = new PlanData();

        foreach ([[null, null], [$start, null], [null, $start]] as [$startsAt, $endsAt]) {
            [$data->startsAt, $data->endsAt] = [$startsAt, $endsAt];

            try {
                $data->night('one', 'hal', []);
                self::fail('No moment.');
            } catch (InvalidNight $refused) {
                self::assertSame('A night has a start and an end.', $refused->getMessage());
            }
        }

        $data->startsAt = $start;
        $data->endsAt = $start->modify('+1 hour');
        $this->expectExceptionMessageIsOrContains('a venue');
        $data->night('one', 'hal', []);
    }

    public function testAMomentIsPutInUtc(): void
    {
        self::assertSame('2027-03-20 23:00:00 UTC', PlanData::utc(new DateTimeImmutable('2027-03-20 19:00'))->format('Y-m-d H:i:s e'));
    }

    public function testAPlanWithoutItsMomentsIsLeftToItsFields(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::never())->method('buildViolation');

        new PlanData()->validate($context);
    }

    public function testEachFormMakesItsOwnData(): void
    {
        foreach ([PlanType::class => PlanData::class, TableType::class => TableData::class, PlayedType::class => PlayedData::class] as $type => $class) {
            self::assertSame($class, $this->forms->create($type)->getConfig()->getDataClass());
        }
    }

    public function testARefusalIsSaidInTheTextsOfTheBundle(): void
    {
        $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $builder->expects(self::once())->method('atPath')->with('endsAt')->willReturnSelf();
        $builder->expects(self::once())->method('setTranslationDomain')->with('tilttek_game_night')->willReturnSelf();
        $builder->expects(self::once())->method('addViolation');
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::once())->method('buildViolation')->with('invalid.end')->willReturn($builder);

        Checks::refuse($context, 'endsAt', 'invalid.end');
    }

    /**
     * @return iterable<string, array{?Range, int}>
     */
    public static function games(): iterable
    {
        yield 'a duel' => [new Range(2, 2), 2];
        yield 'thirty' => [new Range(2, 30), 30];
        yield 'more than a table seats' => [new Range(2, 99), 30];
        yield 'nobody says' => [null, 4];
    }

    #[DataProvider('games')]
    public function testANewTableHasTheSeatsOfItsGame(?Range $players, int $seats): void
    {
        $data = TableData::for(new Site(Database::sqlite())->catalog->add('game', new Details('A game', players: $players)));

        self::assertSame([$seats, null, true, null], [$data->seats, $data->leader, $data->game, $data->key]);
    }

    public function testEachStateOfATableHasItsMark(): void
    {
        $tables = [null, new Table('first', 3), new Table('second', 3), new Table('first', 4), new Table('first', 3, 'ada'), new Table('first', 3, null, 'ada'), new Table('first', 3, 'azul', 'ada')];
        $marks = array_map(TableData::mark(...), $tables);

        self::assertCount(\count($tables), array_unique($marks, \SORT_REGULAR));
        self::assertNull($marks[0]);
        self::assertSame([TableData::mark(new Table('first', 3)), $marks[1]], [$marks[1], TableData::of(new Table('first', 3))->seen]);
        self::assertNull(TableData::for(null)->seen);
    }

    public function testATableGoesThroughItsForm(): void
    {
        self::assertSame(4, TableData::for(null)->seats);
        $table = new Table('first', 3, 'azul', 'ada');
        self::assertEquals($table, TableData::of($table)->table('first', 'azul'));

        $data = new TableData();

        foreach ([[['game' => '1'], 'azul', 'azul'], [[], 'azul', null], [[], null, null]] as [$sent, $game, $kept]) {
            $data = TableData::of($table);
            $form = $this->forms->create(TableType::class, $data, ['leaders' => ['ada' => 'Ada', 'bob' => 'Bob'], 'title' => null === $game ? null : 'Azul']);
            self::assertSame(null !== $game, $form->has('game'));
            $form->submit($sent + ['seats' => '5', 'leader' => 'bob', 'key' => 'abc']);
            self::assertSame([], $this->refused($form));
            self::assertEquals([new Table('first', 5, $kept, 'bob'), 'abc'], [$data->table('first', $game), $data->key]);
        }

        $data->seats = null;
        $this->expectException(InvalidNight::class);
        $data->table('first', null);
    }

    /**
     * @return iterable<string, array{array<string, string>, list<string>}>
     */
    public static function tables(): iterable
    {
        yield 'one seat, no leader' => [['seats' => '1', 'leader' => ''], []];
        yield 'thirty' => [['seats' => '30'], []];
        yield 'none' => [['seats' => '0'], ['seats: This value should be between 1 and 30.']];
        yield 'more' => [['seats' => '31'], ['seats: This value should be between 1 and 30.']];
        yield 'empty' => [['seats' => ''], ['seats: This value should not be null.']];
        yield 'a stranger leads' => [['leader' => 'zed'], ['leader: The selected choice is invalid.']];
    }

    /**
     * @param array<string, string> $sent
     * @param list<string>          $refused
     */
    #[DataProvider('tables')]
    public function testATableIsChecked(array $sent, array $refused): void
    {
        $form = $this->forms->create(TableType::class, new TableData(), ['leaders' => ['ada' => 'Ada']]);
        $form->submit($sent + ['seats' => '4']);

        self::assertSame($refused, $this->refused($form));
    }

    public function testAPlayStartsWithThoseAtTheTableOfItsGame(): void
    {
        $site = new Site(Database::sqlite());
        $site->night(seats: 2);
        $site->nights->addTable('one', new Table('second', 5, 'azul'));
        $site->nights->addTable('one', new Table('third', 5, 'azul'));
        $site->nights->addTable('one', new Table('empty', 5, 'chess'));

        foreach (['ada' => ['second', true], 'bob' => ['third', true], 'cleo' => ['second', false], 'dan' => ['second', true], 'eve' => [null, true]] as $member => [$table, $guest]) {
            $site->nights->register('one', $member, $guest);
            $site->nights->seat('one', $member, $table);
        }

        $night = $site->nights->get('one');
        $values = static fn (PlayedData $data): array => [$data->table, $data->players, $data->guests, $data->minutes];

        self::assertSame(['second', ['ada', 'cleo', 'dan'], 2, null], $values(PlayedData::at($night, 'azul')));
        self::assertSame(['empty', [], 0, null], $values(PlayedData::at($night, 'chess')));
        self::assertSame([null, [], 0, null], $values(PlayedData::at($night, 'gone')));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function plays(): iterable
    {
        yield 'as it was' => [[], []];
        yield 'a whole table, a day long' => [['guests' => '30', 'minutes' => '1440'], []];
        yield 'no guest, a minute' => [['guests' => '0', 'minutes' => '1'], []];
        yield 'nobody knows how long' => [['minutes' => ''], []];
        yield 'no table' => [['table' => ''], ['table: This value should not be null.']];
        yield 'another table' => [['table' => 'gone'], ['table: The selected choice is invalid.']];
        yield 'nobody' => [['players' => []], ['players: This collection should contain 1 element or more.']];
        yield 'a stranger' => [['players' => ['zed']], ['players: The selected choice is invalid.', 'players: This collection should contain 1 element or more.']];
        yield 'more players than a table seats' => [['players' => array_map(static fn (int $number): string => 'member-'.$number, range(1, 31))], ['players: This collection should contain 30 elements or less.']];
        yield 'a full table' => [['players' => array_map(static fn (int $number): string => 'member-'.$number, range(1, 30))], []];
        yield 'too many guests' => [['guests' => '31'], ['guests: This value should be between 0 and 30.']];
        yield 'fewer than none' => [['guests' => '-1'], ['guests: This value should be between 0 and 30.']];
        yield 'nobody says' => [['guests' => ''], ['guests: This value should not be null.']];
        yield 'no time' => [['minutes' => '0'], ['minutes: This value should be between 1 and 1440.']];
        yield 'more than a day' => [['minutes' => '1441'], ['minutes: This value should be between 1 and 1440.']];
    }

    /**
     * @param array<string, mixed> $sent
     * @param list<string>         $refused
     */
    #[DataProvider('plays')]
    public function testAPlayIsChecked(array $sent, array $refused): void
    {
        $form = $this->played(new PlayedData());
        $form->submit($sent + self::PLAYED);

        self::assertSame($refused, $this->refused($form));
    }

    /**
     * What each field says and offers, the names of people and of places never read as keys of a catalogue.
     */
    public function testTheFieldsOfEachForm(): void
    {
        self::assertSame([
            'startsAt' => ['plan.starts_at', null, true, [], []],
            'endsAt' => ['plan.ends_at', 'plan.ends_at_help', true, [], []],
            'venue' => ['plan.venue', null, true, [], ['club' => 'The club', 'cafe' => 'The café']],
            'key' => [null, null, false, [], []],
            'host' => ['plan.host', null, true, [], ['hal' => 'You', 'ivy' => 'Ivy']],
        ], $this->fields($this->forms->create(PlanType::class, new PlanData(), ['venues' => ['club' => 'The club', 'cafe' => 'The café'], 'hosts' => ['hal' => 'You', 'ivy' => 'Ivy']])));
        self::assertSame([
            'game' => ['table.game', 'table.game_help', false, [], []],
            'seats' => ['table.seats', null, true, ['min' => 1, 'max' => 30], []],
            'leader' => ['table.leader', 'table.leader_help', false, [], ['ada' => 'Ada']],
            'key' => [null, null, false, [], []],
            'seen' => [null, null, false, [], []],
        ], $this->fields($form = $this->forms->create(TableType::class, new TableData(), ['leaders' => ['ada' => 'Ada'], 'title' => 'Azul'])));
        self::assertSame([['title' => 'Azul'], 'table.nobody'], [$form->createView()->children['game']->vars['label_translation_parameters'], $form->createView()->children['leader']->vars['placeholder']]);

        $fields = $this->fields($form = $this->played(new PlayedData()));
        self::assertSame(['ada' => 'Ada', 'bob' => 'Bob'], \array_slice($fields['players'][4], 0, 2));
        $fields['players'][4] = [];
        self::assertSame([
            'table' => ['played.table', null, true, [], ['first' => 'tilttek_game_night:table.number{"number":1,"game":""}', 'second' => 'tilttek_game_night:table.name{"number":2,"game":"Azul"}']],
            'players' => ['played.players', 'played.players_help', true, [], []],
            'guests' => ['played.guests', 'played.guests_help', true, ['min' => 0, 'max' => 30], []],
            'minutes' => ['played.minutes', null, false, ['min' => 1, 'max' => 1440], []],
            'key' => [null, null, false, [], []],
        ], $fields);
        self::assertSame([true, true], [$form->get('players')->getConfig()->getOption('expanded'), $form->get('players')->getConfig()->getOption('multiple')]);
        self::assertSame(['plan.choose', 'plan.choose'], [$form->createView()->children['table']->vars['placeholder'], $this->forms->create(PlanType::class)->createView()->children['venue']->vars['placeholder']]);
    }

    /**
     * @return iterable<string, array{class-string<PlanType>|class-string<PlayedType>|class-string<TableType>, array<string, mixed>}>
     */
    public static function options(): iterable
    {
        yield 'venues' => [PlanType::class, ['venues' => [5]]];
        yield 'hosts' => [PlanType::class, ['hosts' => [5]]];
        yield 'leaders' => [TableType::class, ['leaders' => [5]]];
        yield 'title' => [TableType::class, ['title' => 5]];
        yield 'tables' => [PlayedType::class, ['tables' => ['first']]];
        yield 'players' => [PlayedType::class, ['players' => [5]]];
    }

    /**
     * @param class-string<PlanType>|class-string<PlayedType>|class-string<TableType> $type
     * @param array<string, mixed>                                                    $options
     */
    #[DataProvider('options')]
    public function testAnOptionOfAnotherTypeIsRefused(string $type, array $options): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->forms->create($type, null, $options);
    }

    /**
     * @param array<string, string> $sent
     * @param array<string, string> $hosts
     *
     * @return FormInterface<PlanData|null>
     */
    private function plan(PlanData $data, array $sent, array $hosts = []): FormInterface
    {
        $form = $this->forms->create(PlanType::class, $data, ['venues' => ['club' => 'The club', 'cafe' => 'The café'], 'hosts' => $hosts]);

        return $form->submit($sent);
    }

    /**
     * @return FormInterface<PlayedData|null>
     */
    private function played(PlayedData $data): FormInterface
    {
        $players = ['ada' => 'Ada', 'bob' => 'Bob'];

        for ($number = 1; $number <= 31; ++$number) {
            $players['member-'.$number] = 'Member '.$number;
        }

        return $this->forms->create(PlayedType::class, $data, ['tables' => ['first' => ['number' => 1, 'game' => ''], 'second' => ['number' => 2, 'game' => 'Azul']], 'players' => $players]);
    }

    /**
     * The refusals, by the path of their field.
     *
     * @param FormInterface<covariant mixed> $form
     *
     * @return list<string>
     */
    private function refused(FormInterface $form): array
    {
        $refused = [];

        foreach ($form->getErrors(true) as $error) {
            self::assertInstanceOf(FormError::class, $error);
            $name = $error->getOrigin()?->getName() ?? '';
            $refused[] = (true === $error->getOrigin()?->isRoot() ? '' : $name.': ').str_replace("\u{202F}", ' ', $error->getMessage());
        }

        sort($refused);

        return $refused;
    }

    /**
     * @param FormInterface<covariant mixed> $form
     *
     * @return array<string, array{mixed, mixed, mixed, mixed, array<string, mixed>}> the label, the help, whether it is
     *                                                                                required, the attributes and the choices
     */
    private function fields(FormInterface $form): array
    {
        $fields = [];
        self::assertSame('tilttek_game_night', $form->getConfig()->getOption('translation_domain'));

        foreach ($form->createView()->children as $name => $field) {
            $choices = [];

            foreach (\is_array($field->vars['choices'] ?? null) ? $field->vars['choices'] : [] as $choice) {
                self::assertInstanceOf(ChoiceView::class, $choice);
                self::assertIsString($choice->label);
                $choices[$choice->value] = $choice->label;
                self::assertFalse($field->vars['choice_translation_domain']);
            }

            $fields[(string) $name] = [$field->vars['label'], $field->vars['help'], $field->vars['required'], $field->vars['attr'], $choices];
        }

        return $fields;
    }
}
