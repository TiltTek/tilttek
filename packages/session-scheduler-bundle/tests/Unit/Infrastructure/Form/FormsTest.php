<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Form;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validation;
use Tilttek\SessionScheduler\DateProposal;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Checks;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\DatesType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\PostponeType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Repeat;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\SeriesData;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\SeriesType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\StartType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\SubstituteType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\ThroughType;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\WallClock;

#[CoversClass(Checks::class)]
#[CoversClass(DatesType::class)]
#[CoversClass(PostponeType::class)]
#[CoversClass(SeriesData::class)]
#[CoversClass(SeriesType::class)]
#[CoversClass(StartType::class)]
#[CoversClass(SubstituteType::class)]
#[CoversClass(ThroughType::class)]
#[CoversClass(WallClock::class)]
final class FormsTest extends TestCase
{
    private const array MEMBERS = ['ada' => 'Ada', 'bob' => 'Bob', 'gm' => 'You', '5' => 'Five'];

    private const array TYPED = [
        'startsAt' => '2027-03-05T19:00',
        'timeZone' => 'America/Toronto',
        'repeat' => 'weekly',
        'until' => '',
        'minutes' => '180',
        'players' => ['ada', 'bob'],
        'quorum' => '2',
        'notice' => '24',
        'reminder' => '',
    ];

    private FormFactoryInterface $forms;

    #[Override]
    protected function setUp(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $this->forms = Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension($validator))->getFormFactory();
    }

    public function testASeriesIsCreatedFromItsForm(): void
    {
        $data = $this->typed([]);
        $series = $data->series('s1', 'camp', 'gm', null);

        self::assertEquals(new Series('s1', 'camp', 'gm', $this->toronto('2027-03-05 19:00'), RecurrenceRule::parse('FREQ=WEEKLY'), ['ada', 'bob'], 180, 2, 24, null, 0), $series);

        $data = $this->typed(['until' => '2027-06-30', 'repeat' => 'month_weekday', 'reminder' => '48', 'minutes' => '15', 'quorum' => '1', 'notice' => '0', 'players' => []]);
        $series = $data->series('s1', 'camp', 'gm', null);

        self::assertSame([[], 15, 1, 0, 48], [$series->players, $series->minutes, $series->quorum, $series->notice, $series->reminder]);
        self::assertSame(['2027-06-30', true], [$series->rule->until?->format('Y-m-d'), $series->rule->untilIsDate]);
    }

    public function testANewFormAsksForWhatMostTablesDo(): void
    {
        $data = new SeriesData();

        self::assertSame([Repeat::Weekly, 180, [], 1, Series::DEFAULT_NOTICE, 24], [$data->repeat, $data->minutes, $data->players, $data->quorum, $data->notice, $data->reminder]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function refused(): iterable
    {
        yield 'nothing' => [['startsAt' => '', 'timeZone' => '', 'repeat' => '', 'minutes' => '', 'quorum' => '', 'notice' => ''], ['startsAt', 'timeZone', 'repeat', 'minutes', 'quorum', 'notice']];
        yield 'too low' => [['startsAt' => '1999-12-31T23:59', 'until' => '1999-12-31', 'minutes' => '14', 'quorum' => '0', 'notice' => '-1', 'reminder' => '0'], ['startsAt', 'until', 'minutes', 'quorum', 'notice', 'reminder']];
        yield 'too high' => [['startsAt' => '3000-01-01T00:00', 'until' => '3000-01-01', 'minutes' => '1441', 'quorum' => '51', 'notice' => '721', 'reminder' => '169'], ['startsAt', 'until', 'minutes', 'quorum', 'quorum', 'notice', 'reminder']];
        yield 'more players than there are' => [['quorum' => '3'], ['quorum']];
        yield 'none but a quorum of two' => [['players' => []], ['quorum']];
        yield 'an end before the start' => [['until' => '2027-03-04'], ['until']];
        yield 'a stranger among the players' => [['players' => ['ada', 'bob', 'eve']], ['players']];
        yield 'a zone that is none' => [['timeZone' => '+02:00'], ['timeZone']];
        yield 'a rule not offered' => [['repeat' => 'kept'], ['repeat']];
    }

    /**
     * @param array<string, mixed> $typed
     * @param list<string>         $fields
     */
    #[DataProvider('refused')]
    public function testAValueOutOfItsBoundsIsSaidOnItsField(array $typed, array $fields): void
    {
        $form = $this->form(new SeriesData())->submit([...self::TYPED, ...$typed]);

        self::assertFalse($form->isValid());
        self::assertSame($fields, $this->refusedFields($form));
    }

    public function testTheLastDayMayBeTheFirst(): void
    {
        self::assertSame('2027-03-05', $this->typed(['until' => '2027-03-05'])->until?->format('Y-m-d'));
        self::assertSame(1, $this->typed(['players' => [], 'quorum' => '1'])->quorum);
    }

    public function testASeriesHasFiftyPlayersAtMostWithoutItsGameMaster(): void
    {
        $members = array_map(static fn (int $number): string => 'm'.$number, range(1, 51));
        $names = array_combine($members, $members);
        $form = $this->forms->create(SeriesType::class, new SeriesData(), ['members' => $names])->submit(['players' => $members] + self::TYPED);

        self::assertSame(['players'], $this->refusedFields($form));

        $form = $this->forms->create(SeriesType::class, new SeriesData(), ['members' => $names, 'masters' => $names])->submit(['players' => $members, 'gameMaster' => 'm1'] + self::TYPED);

        self::assertSame([], $this->refusedFields($form));
    }

    public function testTheGameMasterChosenIsNotOneOfThePlayers(): void
    {
        $data = SeriesData::of($this->kept());
        $form = $this->form($data, true)->submit([...self::TYPED, 'gameMaster' => 'ada', 'players' => ['ada', 'bob', 'gm'], 'version' => '7']);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));

        $series = $data->series('s1', 'camp', 'gm', $this->kept());

        self::assertSame(['ada', ['bob', 'gm'], 7], [$series->gameMaster, $series->players, $series->version]);
        self::assertSame(['gameMaster'], $this->refusedFields($this->form(SeriesData::of($this->kept()), true)->submit([...self::TYPED, 'gameMaster' => 'eve'])));
        self::assertSame(['gameMaster'], $this->refusedFields($this->form(SeriesData::of($this->kept()), true)->submit([...self::TYPED, 'gameMaster' => ''])));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function starts(): iterable
    {
        foreach (['America/Montreal', 'US/Eastern', 'UTC', 'America/Toronto', 'Europe/Kiev', 'Asia/Calcutta'] as $zone) {
            yield $zone => ['2027-03-05 19:00', $zone];
        }

        yield 'the second 3:30 of October in a zone of two names' => ['@1824946200', 'Europe/Kiev'];
        yield 'a start with seconds' => ['2027-03-05 19:00:42', 'America/Toronto'];
        yield 'the second 1:30 of November' => ['@1825569000', 'America/Toronto'];
    }

    #[DataProvider('starts')]
    public function testAFormSentBackAsItWasChangesNothing(string $start, string $zone): void
    {
        $moment = str_starts_with($start, '@') ? new DateTimeImmutable($start)->setTimezone(new DateTimeZone($zone)) : new DateTimeImmutable($start, new DateTimeZone($zone));
        $kept = new Series('s1', 'camp', 'gm', $moment, RecurrenceRule::parse('FREQ=WEEKLY;UNTIL=20271231'), ['bob', 'ada'], 95, 2, 12, 6, 3);
        $data = SeriesData::of($kept);
        $form = $this->form($data, true)->submit($this->values($this->form($data, true)));

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));

        $series = $data->series('s1', 'camp', 'gm', $kept);

        self::assertEqualsCanonicalizing($kept->players, $series->players);
        self::assertSame([$kept->start->format('c e'), (string) $kept->rule, 95, 2, 12, 6, 3], [$series->start->format('c e'), (string) $series->rule, $series->minutes, $series->quorum, $series->notice, $series->reminder, $series->version]);
    }

    public function testAnOffsetAsksForATimeZone(): void
    {
        foreach (['+02:00', '-05:00'] as $zone) {
            $kept = new Series('s1', 'camp', 'gm', new DateTimeImmutable('2027-03-05 19:00', new DateTimeZone($zone)), RecurrenceRule::parse('FREQ=WEEKLY'), ['ada', 'bob']);
            $form = $this->form(SeriesData::of($kept), true);
            $values = $this->values($form);

            self::assertSame('', $values['timeZone'], $zone);
            self::assertSame(['timeZone'], $this->refusedFields($form->submit($values)));
        }
    }

    public function testAnotherStartOrAnotherZoneIsRead(): void
    {
        $kept = $this->kept();
        $changed = function (array $typed) use ($kept): string {
            $data = SeriesData::of($kept);
            $form = $this->form($data, true);
            $form->submit([...$this->values($form), ...$typed]);

            return $data->series('s1', 'camp', 'gm', $kept)->start->format('c e');
        };

        self::assertSame('2027-03-05T19:01:00-05:00 America/Toronto', $changed(['startsAt' => '2027-03-05T19:01']));
        self::assertSame('2027-03-05T19:00:00+01:00 Europe/Paris', $changed(['timeZone' => 'Europe/Paris']));
    }

    public function testARuleOfTheApplicationIsKeptByItsForm(): void
    {
        $kept = new Series('s1', 'camp', 'gm', $this->toronto('2027-03-05 19:00'), RecurrenceRule::parse('FREQ=WEEKLY;COUNT=10'), ['ada', 'bob'], version: 1);
        $data = SeriesData::of($kept);

        self::assertSame([Repeat::Kept, null], [$data->repeat, $data->until]);

        $form = $this->forms->create(SeriesType::class, $data, ['members' => self::MEMBERS, 'masters' => self::MEMBERS, 'kept' => true]);
        $form->submit($this->values($form));

        self::assertTrue($form->isValid());
        self::assertSame('FREQ=WEEKLY;COUNT=10', (string) $data->series('s1', 'camp', 'gm', $kept)->rule);

        $timed = SeriesData::of(new Series('s1', 'camp', 'gm', $this->toronto('2027-03-05 19:00'), RecurrenceRule::parse('FREQ=WEEKLY;UNTIL=20271231T030000Z'), []));

        self::assertNull($timed->until, 'an end at a moment is not a day');
    }

    public function testAVersionThatIsNoNumberIsTheFirst(): void
    {
        $data = $this->typed([]);

        foreach (['x' => 0, '-3' => 0, '4' => 4] as $typed => $version) {
            $data->version = (string) $typed;

            self::assertSame($version, $data->series('s1', 'camp', 'gm', $this->kept())->version);
            self::assertSame(0, $data->series('s1', 'camp', 'gm', null)->version);
        }
    }

    public function testDataWithoutWhatASeriesNeedsMakesNone(): void
    {
        foreach (['startsAt', 'repeat', 'minutes', 'quorum', 'notice'] as $field) {
            $data = $this->typed([]);
            $data->{$field} = null;

            try {
                $data->series('s1', 'camp', 'gm', null);
                self::fail($field);
            } catch (InvalidSchedule $refused) {
                self::assertStringStartsWith('A series has a first session', $refused->getMessage());
            }
        }

        $data = $this->typed([]);
        $data->timeZone = null;

        self::assertSame('UTC', $data->series('s1', 'camp', 'gm', null)->start->getTimezone()->getName());
    }

    public function testTheZonesTheListNoLongerHasAreNamedAsItNamesThem(): void
    {
        self::assertSame(['America/Toronto', 'America/New_York', 'America/Toronto', 'Etc/UTC', '+02:00'], array_map(SeriesData::zone(...), ['America/Montreal', 'US/Eastern', 'America/Toronto', 'UTC', '+02:00']));
    }

    public function testTheChoicesOfTheFormNameTheMembers(): void
    {
        $view = $this->form(new SeriesData(), true)->createView();

        self::assertSame(['Ada', 'Bob', 'You', 'Five'], array_map(static fn (ChoiceView $choice): mixed => $choice->label, self::flat($view['players']->vars['choices'])));
        self::assertSame(['Ada', 'Bob', 'You', 'Five'], array_map(static fn (ChoiceView $choice): mixed => $choice->label, self::flat($view['gameMaster']->vars['choices'])));
        self::assertSame(['repeat.weekly', 'repeat.two_weeks', 'repeat.three_weeks', 'repeat.four_weeks', 'repeat.month_weekday', 'repeat.month_day'], array_map(static fn (ChoiceView $choice): mixed => $choice->label, self::flat($view['repeat']->vars['choices'])));
        self::assertFalse($view['players']->vars['choice_translation_domain']);
        self::assertSame([['role' => 'group', 'aria-labelledby' => 'tilttek-session-scheduler-players'], ['id' => 'tilttek-session-scheduler-players']], [$view['players']->vars['attr'], $view['players']->vars['label_attr']]);
        self::assertArrayNotHasKey('gameMaster', $this->form(new SeriesData())->all());
    }

    public function testTheFormsOfOneChange(): void
    {
        $start = $this->forms->create(StartType::class, ['startsAt' => new DateTimeImmutable('2027-03-05 19:00 UTC')]);

        self::assertSame('2027-03-05T19:00', $start->createView()['startsAt']->vars['value']);
        self::assertSame('2027-04-02T20:15:00+00:00', $this->date($start->submit(['startsAt' => '2027-04-02T20:15']), 'startsAt'));

        foreach (['', '1999-12-31T00:00', '3000-01-01T00:00', 'soon'] as $wrong) {
            self::assertSame(['startsAt'], $this->refusedFields($this->forms->create(StartType::class)->submit(['startsAt' => $wrong])), $wrong);
        }

        foreach (['1' => [], (string) SessionScheduler::MAX_POSTPONE => [], '0' => ['days'], (string) (SessionScheduler::MAX_POSTPONE + 1) => ['days'], '' => ['days']] as $days => $fields) {
            self::assertSame($fields, $this->refusedFields($this->forms->create(PostponeType::class)->submit(['days' => (string) $days])), 'days '.$days);
        }

        $through = $this->forms->create(ThroughType::class, ['through' => new DateTimeImmutable('2027-06-05 UTC')]);

        self::assertSame([['through'], '2027-06-05'], [array_keys($through->all()), $through->createView()['through']->vars['value']]);
        self::assertSame('2027-06-30T00:00:00+00:00', $this->date($through->submit(['through' => '2027-06-30']), 'through'));
        self::assertSame(['through'], $this->refusedFields($this->forms->create(ThroughType::class)->submit(['through' => ''])));
        self::assertSame(['through'], $this->refusedFields($this->forms->create(ThroughType::class)->submit(['through' => '1999-12-31'])));

        foreach (['1' => [], (string) DateProposal::MAX_CANDIDATES => [], '0' => ['count'], (string) (DateProposal::MAX_CANDIDATES + 1) => ['count'], '' => ['count']] as $count => $fields) {
            self::assertSame($fields, $this->refusedFields($this->forms->create(ThroughType::class, null, ['counted' => true])->submit(['through' => '2027-06-30', 'count' => (string) $count])), 'count '.$count);
        }
    }

    public function testASubstituteIsChosenOrNobodyIs(): void
    {
        $chosen = function (string $typed): mixed {
            $form = $this->forms->create(SubstituteType::class, ['gameMaster' => 'ada'], ['members' => self::MEMBERS])->submit(['gameMaster' => $typed]);

            return $form->isValid() ? $form->get('gameMaster')->getData() : false;
        };

        self::assertSame(['bob', '5', null, false], [$chosen('bob'), $chosen('5'), $chosen(''), $chosen('eve')]);
    }

    public function testTheDatesLeftEmptyAreNotAsked(): void
    {
        $form = $this->forms->create(DatesType::class);

        self::assertCount(8, $form);
        self::assertSame([true, false], [$form->get('date1')->isRequired(), $form->get('date2')->isRequired()]);
        self::assertSame(['number' => 8], $form->createView()['date8']->vars['label_translation_parameters']);

        $form->submit(['date1' => '', 'date3' => '2027-04-02T20:15']);

        self::assertSame(['2027-04-02T20:15:00+00:00', null], [$this->date($form, 'date3'), $form->get('date1')->getData()]);
        self::assertSame(['date2'], $this->refusedFields($this->forms->create(DatesType::class)->submit(['date2' => '1999-12-31T00:00'])));
    }

    /**
     * Each kind of form has a token of its own, in the domain of the bundle.
     */
    public function testEachFormSpeaksTheDomainOfTheBundle(): void
    {
        foreach ([DatesType::class, PostponeType::class, SeriesType::class, StartType::class, SubstituteType::class, ThroughType::class] as $type) {
            self::assertSame(Checks::DOMAIN, $this->forms->createBuilder($type)->getOption('translation_domain'));
        }
    }

    /**
     * @param array<string, mixed> $typed
     */
    private function typed(array $typed): SeriesData
    {
        $data = new SeriesData();
        $form = $this->form($data)->submit([...self::TYPED, ...$typed]);
        self::assertTrue($form->isValid(), (string) $form->getErrors(true));

        return $data;
    }

    /**
     * @return FormInterface<SeriesData>
     */
    private function form(SeriesData $data, bool $edits = false): FormInterface
    {
        return $this->forms->create(SeriesType::class, $data, ['members' => self::MEMBERS, 'masters' => $edits ? self::MEMBERS : []]);
    }

    private function kept(): Series
    {
        return new Series('s1', 'camp', 'gm', $this->toronto('2027-03-05 19:00'), RecurrenceRule::parse('FREQ=WEEKLY'), ['ada', 'bob'], version: 3);
    }

    private function toronto(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment, new DateTimeZone('America/Toronto'));
    }

    /**
     * What a browser sends back of the form as it shows it.
     *
     * @param FormInterface<SeriesData> $form
     *
     * @return array<string, mixed>
     */
    private function values(FormInterface $form): array
    {
        $view = $form->createView();
        $values = [];

        foreach ($view as $name => $field) {
            $values[(string) $name] = $field->vars['value'];
        }

        foreach (['timeZone', 'repeat', 'gameMaster'] as $choice) {
            $shown = array_column(self::flat($view[$choice]->vars['choices']), 'value');
            $values[$choice] = \in_array($values[$choice], $shown, true) ? $values[$choice] : '';
        }

        $values['players'] = $form->get('players')->getData();

        return $values;
    }

    /**
     * @return list<ChoiceView>
     */
    private static function flat(mixed $choices): array
    {
        self::assertIsIterable($choices);
        $flat = [];

        foreach ($choices as $choice) {
            $flat = [...$flat, ...($choice instanceof ChoiceView ? [$choice] : self::flat($choice))];
        }

        return $flat;
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $form
     */
    private function date(FormInterface $form, string $field): ?string
    {
        $date = $form->isValid() ? $form->get($field)->getData() : null;

        return $date instanceof DateTimeImmutable ? $date->format(\DATE_ATOM) : null;
    }

    /**
     * The fields refused, one entry per refusal.
     *
     * @template T
     *
     * @param FormInterface<T> $form
     *
     * @return list<string>
     */
    private function refusedFields(FormInterface $form): array
    {
        $fields = [];

        foreach ($form->all() as $name => $field) {
            $fields = [...$fields, ...array_fill(0, \count($field->getErrors(true)), (string) $name)];
        }

        return [...$fields, ...array_map(static fn (mixed $error): string => 'form', iterator_to_array($form->getErrors(), false))];
    }

    public function testEveryFieldIsNamedAndSaysWhetherItIsAsked(): void
    {
        $types = [
            [SeriesType::class, ['masters' => ['gm' => 'You']], [
                'startsAt' => ['series.starts_at', true],
                'timeZone' => ['series.time_zone', true],
                'repeat' => ['series.repeat', true],
                'until' => ['series.until', false],
                'minutes' => ['series.minutes', true],
                'gameMaster' => ['series.game_master', true],
                'players' => ['series.players', false],
                'quorum' => ['series.quorum', true],
                'notice' => ['series.notice', true],
                'reminder' => ['series.reminder', false],
            ]],
            [StartType::class, [], ['startsAt' => ['start.starts_at', true]]],
            [PostponeType::class, [], ['days' => ['postpone.days', true]]],
            [SubstituteType::class, [], ['gameMaster' => ['substitute.game_master', false]]],
            [ThroughType::class, ['counted' => true], ['through' => ['through.day', true], 'count' => ['through.count', true]]],
            [DatesType::class, [], ['date1' => ['dates.date', true]] + array_fill_keys(array_map(static fn (int $number): string => 'date'.$number, range(2, 8)), ['dates.date', false])],
        ];

        foreach ($types as [$type, $options, $fields]) {
            $shown = [];

            foreach ($this->forms->create($type, null, $options)->createView() as $name => $field) {
                if (!\in_array('hidden', (array) $field->vars['block_prefixes'], true)) {
                    $shown[$name] = [$field->vars['label'], $field->vars['required']];
                }
            }

            self::assertSame($fields, $shown);
        }
    }

    public function testAnOptionOfAnotherTypeIsRefused(): void
    {
        foreach ([[SeriesType::class, ['members' => [1]]], [SeriesType::class, ['masters' => [1]]], [SeriesType::class, ['kept' => 'yes']], [SubstituteType::class, ['members' => [1]]], [ThroughType::class, ['counted' => 1]]] as [$type, $options]) {
            try {
                $this->forms->create($type, null, $options);
                self::fail($type);
            } catch (InvalidOptionsException $refused) {
                self::assertStringContainsString(array_key_first($options), $refused->getMessage());
            }
        }
    }

    public function testAMemberWhoseIdentifierIsANumberStaysAText(): void
    {
        $data = SeriesData::of($this->kept());
        $form = $this->form($data, true)->submit([...self::TYPED, 'gameMaster' => '5', 'players' => ['ada', '5'], 'quorum' => '1']);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(['5', ['ada', '5']], [$data->gameMaster, $data->players]);
    }

    public function testTheFormMakesItsOwnData(): void
    {
        $form = $this->forms->create(SeriesType::class, null, ['members' => self::MEMBERS])->submit([...self::TYPED, 'reminder' => '1']);
        $data = $form->getData();

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertInstanceOf(SeriesData::class, $data);
        self::assertSame(1, $data->reminder);
    }

    public function testTheRuleKeptIsOfferedFirstAndTheBoxesAreTicked(): void
    {
        $view = $this->forms->create(SeriesType::class, null, ['kept' => true, 'members' => self::MEMBERS])->createView();

        self::assertSame(array_map(static fn (Repeat $repeat): string => $repeat->value, [Repeat::Kept, ...Repeat::offered()]), array_column(self::flat($view['repeat']->vars['choices']), 'value'));
        self::assertContainsOnlyInstancesOf(ChoiceView::class, (array) $view['repeat']->vars['choices']);
        self::assertTrue($view['players']->vars['expanded']);
        self::assertFalse($this->forms->create(SubstituteType::class)->createView()['gameMaster']->vars['choice_translation_domain']);
    }

    public function testDataInItsBoundsIsRefusedNothing(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::never())->method('buildViolation');

        $this->typed([])->validate($context);
    }
}
