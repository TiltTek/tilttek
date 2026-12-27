<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Form;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Csrf\Type\FormTypeCsrfExtension;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validation;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Jury;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContestBundle\Application\Fingerprint;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Infrastructure\Form\ContestData;
use Tilttek\CosplayContestBundle\Infrastructure\Form\ContestType;
use Tilttek\CosplayContestBundle\Infrastructure\Form\DivisionData;
use Tilttek\CosplayContestBundle\Infrastructure\Form\DivisionType;
use Tilttek\CosplayContestBundle\Infrastructure\Form\EntryData;
use Tilttek\CosplayContestBundle\Infrastructure\Form\EntryType;
use Tilttek\CosplayContestBundle\Infrastructure\Form\ScoreType;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ContestData::class)]
#[CoversClass(ContestType::class)]
#[CoversClass(DivisionData::class)]
#[CoversClass(DivisionType::class)]
#[CoversClass(EntryData::class)]
#[CoversClass(EntryType::class)]
#[CoversClass(ScoreType::class)]
final class FormsTest extends TestCase
{
    private const array CONTEST = [
        'id' => 'gala', 'name' => 'Gala', 'opens' => '2026-04-01T00:00', 'closes' => '2026-06-01T00:00', 'entriesPerPerson' => '2', 'changeoverSeconds' => '15',
        'divisions' => [['id' => '', 'label' => 'Solo', 'capacity' => '5', 'stageSeconds' => '90'], ['id' => '', 'label' => ' ', 'capacity' => '', 'stageSeconds' => '']],
        'showAt' => '2026-06-02T15:00', 'judgingOpens' => '2026-06-02T10:00', 'judgingCloses' => '2026-06-02T12:00', 'voteOpens' => '2026-06-02T10:00', 'voteCloses' => '2026-06-02T14:00',
        'published' => '1', 'bestInShow' => '1',
    ];

    private const array ENTRY = ['key' => 'k', 'division' => '42', 'people' => ['bob', '42'], 'character' => 'Fox', 'source' => 'Work', 'stageSeconds' => '90', 'photos' => 'public', 'minor' => '1', 'guardianConsent' => '1'];

    public function testAContestFilledIn(): void
    {
        $data = ContestData::blank();
        self::assertCount(3, $data->divisions);
        self::assertNull($data->seen);
        $form = $this->contest($data, self::CONTEST);
        self::assertSame([], $this->errors($form));

        $contest = $data->contest('gala');
        self::assertSame(['Gala', 2, 15, '2026-04-01T00:00:00+00:00', '2026-06-01T00:00:00+00:00'], [$contest->name, $contest->entriesPerPerson, $contest->changeoverSeconds, $contest->opens->format('c'), $contest->closes->format('c')]);
        self::assertCount(1, $contest->divisions);
        self::assertMatchesRegularExpression('/^d-[0-9a-f]{32}$/D', $contest->divisions[0]->id);
        self::assertSame(['Solo', 5, 90], [$contest->divisions[0]->label, $contest->divisions[0]->capacity, $contest->divisions[0]->maxStageSeconds]);
        self::assertEquals(Site::timetable(), $data->timetable());
        self::assertSame([true, true], [$data->published, $data->bestInShow]);
    }

    public function testTheSettingsOfAContestComeBackAsTheyAre(): void
    {
        $site = new Site(Database::sqlite());
        $site->open(published: false);

        $show = $site->show();
        $data = ContestData::of($show);

        self::assertSame(Fingerprint::settings($show), $data->seen);
        self::assertEquals([$show->contest, $show->timetable, 'gala', false, true], [$data->contest('gala'), $data->timetable(), $data->id, $data->published, $data->bestInShow]);
        self::assertCount(5, $data->divisions);
        self::assertSame(['seen', 'name'], \array_slice(array_keys(self::factory()->create(ContestType::class, $data)->all()), 0, 2));
        self::assertSame(['id', 'name'], \array_slice(array_keys(self::factory()->create(ContestType::class, $data, ['is_new' => true])->all()), 0, 2));
        self::assertSame(['tilttek_cosplay_contest', 'tilttek_cosplay_contest_settings'], array_map(self::factory()->create(ContestType::class)->getConfig()->getOption(...), ['translation_domain', 'csrf_token_id']));

        $lines = array_map(static fn (int $number): Division => new Division('d-'.$number, 'Division'), range(1, 19));
        $site->registry->configure(Site::contest(divisions: $lines), new Timetable(), true, true);
        self::assertCount(20, ContestData::of($site->show())->divisions);
    }

    public function testAContestOutOfItsShape(): void
    {
        foreach ([
            [['id' => 'Gala'], ['id']], [['id' => 'gala '.str_repeat('a', 60)], ['id']], [['id' => str_repeat('a', 65)], ['id']], [['id' => ''], ['id']], [['id' => '-a'], ['id']],
            [['name' => ''], ['name']], [['name' => str_repeat('é', 201)], ['name']],
            [['opens' => ''], ['opens']], [['closes' => ''], ['closes']], [['closes' => '2026-04-01T00:00'], ['closes']],
            [['entriesPerPerson' => '0'], ['entriesPerPerson']], [['entriesPerPerson' => '11'], ['entriesPerPerson']], [['entriesPerPerson' => ''], ['entriesPerPerson']],
            [['changeoverSeconds' => '-1'], ['changeoverSeconds']], [['changeoverSeconds' => '601'], ['changeoverSeconds']], [['changeoverSeconds' => ''], ['changeoverSeconds']],
            [['judgingOpens' => ''], ['judgingCloses']], [['voteCloses' => ''], ['voteCloses']],
            [['divisions' => []], ['divisions']], [['divisions' => 'x'], ['divisions']],
            [['divisions' => [['label' => 'Solo', 'capacity' => '0', 'stageSeconds' => '9']]], ['capacity', 'stageSeconds']],
            [['divisions' => [['label' => str_repeat('a', 101), 'capacity' => '1001', 'stageSeconds' => '901']]], ['label', 'capacity', 'stageSeconds']],
            [['divisions' => array_fill(0, 10_000, ['label' => 'Solo'])], ['divisions']],
        ] as [$fields, $refused]) {
            self::assertSame($refused, $this->errors($this->contest(ContestData::blank(), $fields + self::CONTEST)), json_encode(array_keys($fields), \JSON_THROW_ON_ERROR).$refused[0]);
        }

        foreach ([['id' => str_repeat('a', 64)], ['id' => '0-a'], ['name' => str_repeat('é', 200)], ['entriesPerPerson' => '1', 'changeoverSeconds' => '0'], ['entriesPerPerson' => '10', 'changeoverSeconds' => '600'], ['divisions' => array_fill(0, 20, ['label' => 'Solo'])], ['divisions' => [['label' => str_repeat('a', 100), 'capacity' => '1', 'stageSeconds' => '10'], ['label' => 'b', 'capacity' => '1000', 'stageSeconds' => '900']]]] as $fields) {
            self::assertSame([], $this->errors($this->contest(ContestData::blank(), $fields + self::CONTEST)));
        }
    }

    public function testALineTooManyIsNeverBuilt(): void
    {
        $form = $this->contest(ContestData::blank(), ['divisions' => array_fill(0, 10_000, ['label' => 'Solo'])] + self::CONTEST);

        self::assertCount(Contest::MAX_DIVISIONS + 1, $form->get('divisions'));

        // A line under a name that no form may have is a line like the others.
        self::assertSame([], $this->errors($this->contest(ContestData::blank(), ['divisions' => ['a b' => ['label' => 'Solo'], '!' => ['label' => 'Duo']]] + self::CONTEST)));
    }

    public function testAContestWithoutItsDatesNorItsNumbersIsNone(): void
    {
        foreach (['opens', 'closes', 'entriesPerPerson', 'changeoverSeconds'] as $missing) {
            $data = ContestData::blank();
            $data->opens = new DateTimeImmutable('2026-04-01');
            $data->closes = new DateTimeImmutable('2026-06-01');
            $data->{$missing} = null;

            try {
                $data->contest('gala');
                self::fail('The contest is refused.');
            } catch (InvalidCosplayContest $invalid) {
                self::assertStringContainsString('its dates', $invalid->getMessage());
            }
        }
    }

    public function testADivisionKeepsItsIdentifierAndItsTimeByDefault(): void
    {
        $data = DivisionData::of(new Division('solo', 'Solo', 3, 45));
        self::assertEquals(new Division('solo', 'Solo', 3, 45), $data->division());
        $data->stageSeconds = null;
        $spaces = new DivisionData();
        $spaces->label = ' ';
        self::assertSame(Division::DEFAULT_STAGE_SECONDS, $data->division()->maxStageSeconds);
        self::assertSame([true, false, true], [new DivisionData()->isBlank(), $data->isBlank(), $spaces->isBlank()]);
    }

    public function testAnEntryFilledIn(): void
    {
        $data = EntryData::blank();
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', (string) $data->key);
        $form = $this->entry($data, self::ENTRY);
        self::assertSame([[], '42'], [$this->errors($form), $form->get('division')->getData()]);

        $entry = $data->entry('e-1', 'ada');
        self::assertSame(['e-1', '42', ['ada', 'bob', '42'], 'Fox', 'Work', 90, null, PhotoConsent::Public, true, true, 'k'], [$entry->id, $entry->division, $entry->contestants, $entry->character, $entry->source, $entry->stageSeconds, $entry->music, $entry->photos, $entry->minor, $entry->guardianConsent, $data->key]);
        self::assertSame(['bob', '42'], $data->entry('e-1', null)->contestants);
        self::assertSame(['bob', '42'], array_values($data->people));
        self::assertSame(['bob', '42'], $data->entry('e-1', 'bob')->contestants);
    }

    public function testAnEntryOutOfItsShape(): void
    {
        foreach ([
            [['division' => ''], ['division']], [['division' => 'ghost'], ['division']], [['people' => ['jo']], ['people']],
            [['character' => ''], ['character']], [['character' => str_repeat('é', 201)], ['character']], [['source' => ''], ['source']], [['source' => str_repeat('é', 201)], ['source']],
            [['stageSeconds' => ''], ['stageSeconds']], [['stageSeconds' => '0'], ['stageSeconds']], [['stageSeconds' => '901'], ['stageSeconds']],
            [['photos' => ''], ['photos']], [['photos' => 'forged'], ['photos']], [['minor' => null], ['guardianConsent']],
        ] as [$fields, $refused]) {
            self::assertSame($refused, $this->errors($this->entry(EntryData::blank(), $fields + self::ENTRY)), $refused[0]);
        }

        foreach ([['stageSeconds' => '1', 'character' => str_repeat('é', 200), 'source' => str_repeat('é', 200)], ['stageSeconds' => '900', 'people' => []], ['minor' => null, 'guardianConsent' => null]] as $fields) {
            self::assertSame([], $this->errors($this->entry(EntryData::blank(), $fields + self::ENTRY)));
        }
    }

    public function testAGroupHasTwentyContestantsAtMostWithWhoRegisters(): void
    {
        $names = array_map(static fn (int $number): string => 'm-'.$number, range(1, 20));
        $people = array_combine($names, $names);
        self::assertSame([], $this->errors($this->entry(EntryData::blank(), ['people' => \array_slice($names, 1)] + self::ENTRY, ['people' => $people])));
        self::assertSame(['people'], $this->errors($this->entry(EntryData::blank(), ['people' => $names] + self::ENTRY, ['people' => $people])));

        $kept = EntryData::of(Site::entry('e-1', people: ['ada']));
        self::assertSame([], $this->errors($this->entry($kept, ['people' => $names] + self::ENTRY, ['people' => $people, 'is_new' => false])));
        self::assertSame([], $this->errors($this->entry($kept, ['people' => ['m-1']] + self::ENTRY, ['people' => $people, 'is_new' => false])));
        self::assertSame(['people'], $this->errors($this->entry($kept, ['people' => []] + self::ENTRY, ['people' => $people, 'is_new' => false])));
    }

    public function testAnEntryComesBackAsItIsAndKeepsItsDivision(): void
    {
        $entry = Site::entry('e-1', 'solo', ['ada', 'bob'], PhotoConsent::Contest, true, true)->withStageSeconds(75);
        $data = EntryData::of($entry);
        self::assertEquals($entry, $data->entry('e-1', null));
        self::assertSame([Fingerprint::entry($entry), null], [$data->seen, $data->key]);

        $form = $this->entry($data, ['division' => '42', 'seen' => 'x', 'people' => ['bob']] + self::ENTRY, ['is_new' => false]);
        self::assertSame(['solo', 'x', ['bob']], [$data->division, $data->seen, array_values($data->people)]);
        self::assertFalse($form->has('division'));
        self::assertFalse($form->has('key'));
        self::assertFalse(self::factory()->create(EntryType::class, EntryData::blank(), ['is_new' => true])->has('seen'));
        self::assertFalse(self::factory()->create(EntryType::class, EntryData::blank())->has('people'));
    }

    /**
     * The member finds the box as they left it; the team's own box starts empty, and says what is left to do.
     */
    public function testTheBoxOfTheGuardianIsOfTheMemberOrOfTheTeam(): void
    {
        foreach ([
            [false, false, false, 'entry.guardian', 'entry.guardian_help'],
            [true, false, true, 'entry.guardian', 'entry.guardian_waiting'],
            [false, true, false, 'entry.guardian_confirm', 'entry.guardian_help'],
            [true, true, false, 'entry.guardian_confirm', 'entry.guardian_said'],
        ] as [$isUnconfirmed, $confirms, $ticked, $label, $help]) {
            $entry = Site::entry('e-1', minor: true);
            $data = EntryData::of($entry, $isUnconfirmed, $confirms);
            $box = self::factory()->create(EntryType::class, $data, ['confirms' => $confirms, 'unconfirmed' => $isUnconfirmed])->get('guardianConsent')->getConfig();
            self::assertSame([$ticked, $label, $help], [$data->guardianConsent, $box->getOption('label'), $box->getOption('help')]);
            self::assertSame(Fingerprint::entry($entry, $isUnconfirmed), $data->seen);
        }

        self::assertTrue(EntryData::of(Site::entry('e-1', minor: true), true)->guardianConsent);

        foreach ([false, true] as $confirms) {
            self::assertTrue(EntryData::of(Site::entry('e-1', minor: true, guardian: true), confirms: $confirms)->guardianConsent);
        }
    }

    /**
     * Sent without its box or with it unticked, an entry with a minor stays one.
     */
    public function testTheBoxOfAMinorIsKeptTicked(): void
    {
        foreach ([[true, true], [false, false]] as [$keeps, $minor]) {
            $data = EntryData::of(Site::entry('e-1', minor: true));
            $form = $this->entry($data, ['minor' => null, 'guardianConsent' => null] + self::ENTRY, ['is_new' => false, 'keeps_minor' => $keeps]);
            self::assertSame([$minor, $keeps, $keeps ? 'entry.minor_kept' : null], [$data->minor, $form->get('minor')->isDisabled(), $form->get('minor')->getConfig()->getOption('help')]);
        }
    }

    public function testTheMusicOfAnEntry(): void
    {
        $fields = static fn (array $options): array => array_values(array_intersect(['file', 'withoutMusic'], array_keys(self::factory()->create(EntryType::class, EntryData::blank(), $options)->all())));
        self::assertSame([[], ['file'], ['file', 'withoutMusic'], ['withoutMusic']], array_map($fields, [[], ['takes_music' => true], ['takes_music' => true, 'has_music' => true], ['has_music' => true]]));
        $help = static fn (bool $has): mixed => self::factory()->create(EntryType::class, EntryData::blank(), ['takes_music' => true, 'has_music' => $has])->get('file')->getConfig()->getOption('help');
        self::assertSame(['entry.music_help', 'entry.music_replace'], [$help(false), $help(true)]);

        $wave = 'RIFF'.pack('V', 36).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8_000, 8_000, 1, 8).'data'.pack('V', 0);

        foreach ([['song.wav', $wave, []], ['song.mp3', '<?php echo 1;', ['file']], ['song.wav', $wave.str_repeat("\0", 20_000_000), ['file']]] as [$name, $content, $refused]) {
            $path = (string) tempnam(sys_get_temp_dir(), 'music');
            file_put_contents($path, $content);
            $data = EntryData::blank();
            self::assertSame($refused, $this->errors($this->entry($data, ['file' => new UploadedFile($path, $name, 'audio/mpeg', test: true)] + self::ENTRY, ['takes_music' => true])));
            self::assertSame($name, $data->file?->getClientOriginalName());
            unlink($path);
        }
    }

    public function testAGridAsksForEachCriterion(): void
    {
        $grid = Site::grid(5);
        $form = self::factory()->create(ScoreType::class, null, ['criteria' => Jury::criteria()]);
        $form->submit(array_map(strval(...), $grid));
        self::assertSame([[], $grid], [$this->errors($form), $form->getData()]);
        self::assertSame(['tilttek_cosplay_contest', 'tilttek_cosplay_contest_score'], array_map($form->getConfig()->getOption(...), ['translation_domain', 'csrf_token_id']));

        $first = (string) array_key_first($grid);
        $criterion = Jury::criteria()[0];
        self::assertSame(['criteria.'.$first, ['min' => $criterion->min, 'max' => $criterion->max, 'weight' => $criterion->weight]], [$form->get($first)->getConfig()->getOption('label'), $form->get($first)->getConfig()->getOption('help_translation_parameters')]);

        foreach (['', '-1', '11', 'x'] as $value) {
            $form = self::factory()->create(ScoreType::class, null, ['criteria' => Jury::criteria()]);
            $form->submit([$first => $value] + $grid);
            self::assertSame([$first], $this->errors($form));
        }
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return FormInterface<ContestData>
     */
    private function contest(ContestData $data, array $fields): FormInterface
    {
        $form = self::factory()->create(ContestType::class, $data, ['is_new' => true]);
        $form->submit($fields);

        return $form;
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, mixed> $options
     *
     * @return FormInterface<EntryData>
     */
    private function entry(EntryData $data, array $fields, array $options = []): FormInterface
    {
        $form = self::factory()->create(EntryType::class, $data, $options + ['is_new' => true, 'people' => ['bob' => 'Bob', '42' => 'Forty-two'], 'divisions' => ['solo' => 'Solo', '42' => 'Group']]);
        $form->submit(array_intersect_key($fields, $form->all()));

        return $form;
    }

    private static function factory(): FormFactoryInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new ValidatorExtension(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()))
            ->addTypeExtension(new FormTypeCsrfExtension(new CsrfTokenManager(), false))
            ->getFormFactory();
    }

    /**
     * @param FormInterface<covariant mixed> $form
     *
     * @return list<string> the fields refused, once each
     */
    private function errors(FormInterface $form): array
    {
        $fields = [];

        foreach ($form->getErrors(true) as $error) {
            $fields[] = $error->getOrigin()?->getName() ?? '';
        }

        return array_values(array_unique($fields));
    }

    /**
     * A date missing is told once, at its own field.
     */
    public function testAMissingDateIsToldOnce(): void
    {
        foreach (['opens', 'closes'] as $missing) {
            self::assertCount(1, $this->contest(ContestData::blank(), [$missing => ''] + self::CONTEST)->getErrors(true));
        }
    }

    public function testAnEntryWithoutItsSecondsIsNone(): void
    {
        $data = EntryData::of(Site::entry('e-1'));
        $data->stageSeconds = null;

        $this->expectException(InvalidCosplayContest::class);
        $data->entry('e-1', null);
    }

    public function testTheChecksAnswerToTheValidator(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects($this->never())->method('buildViolation');
        $contest = ContestData::blank();
        $contest->divisions[0]->label = 'Solo';
        $contest->validate($context);
        EntryData::blank()->validate($context);
    }

    public function testAnOptionOfAnotherTypeIsRefused(): void
    {
        $refused = 0;

        foreach ([[ContestType::class, 'is_new', 1], [EntryType::class, 'people', [1]], [EntryType::class, 'divisions', [1]], [EntryType::class, 'is_new', 1], [EntryType::class, 'keeps_minor', 1], [EntryType::class, 'confirms', 1], [EntryType::class, 'unconfirmed', 1], [EntryType::class, 'has_music', 1], [EntryType::class, 'takes_music', 1], [ScoreType::class, 'criteria', ['x']]] as [$type, $option, $value]) {
            try {
                self::factory()->create($type, null, [$option => $value]);
            } catch (InvalidOptionsException $invalid) {
                self::assertStringContainsString($option, $invalid->getMessage());
                ++$refused;
            }
        }

        self::assertSame(10, $refused);
        self::assertSame([ContestData::class, EntryData::class], array_map(static fn (string $type): ?string => self::factory()->create($type)->getConfig()->getDataClass(), [ContestType::class, EntryType::class]));
        self::assertTrue(self::factory()->create(EntryType::class)->has('seen'));
    }

    /**
     * What a browser shows and checks before it sends the form.
     */
    public function testEachFieldHasItsLabelItsHelpAndItsBounds(): void
    {
        $names = ['bob' => 'Bob'];
        $contest = self::factory()->create(ContestType::class, ContestData::blank(), ['is_new' => true]);
        self::assertSame([
            'id' => 'contest.id|contest.id_help|required|{"maxlength":64}|',
            'name' => 'contest.name|null|required|{"maxlength":200}|',
            'opens' => 'contest.opens|null|required|[]|',
            'closes' => 'contest.closes|null|required|[]|',
            'divisions' => 'contest.divisions|contest.divisions_help|required|[]|',
            'entriesPerPerson' => 'contest.per_person|null|required|{"min":1,"max":10}|',
            'changeoverSeconds' => 'contest.changeover|null|required|{"min":0,"max":600}|',
            'showAt' => 'contest.show_at|null||[]|',
            'judgingOpens' => 'contest.judging_opens|null||[]|',
            'judgingCloses' => 'contest.judging_closes|null||[]|',
            'voteOpens' => 'contest.vote_opens|null||[]|',
            'voteCloses' => 'contest.vote_closes|null||[]|',
            'bestInShow' => 'contest.best_in_show|null||[]|',
            'published' => 'contest.published|null||[]|',
        ], $this->shown($contest));
        self::assertSame([false, false, false], [$contest->get('divisions')->get('0')->getConfig()->getOption('label'), $contest->get('divisions')->getConfig()->getOption('prototype'), $contest->get('divisions')->getConfig()->getErrorBubbling()]);
        self::assertSame([
            'id' => 'null|null||[]|',
            'label' => 'division.label|null||{"maxlength":100}|',
            'capacity' => 'division.capacity|null||{"min":1,"max":1000}|',
            'stageSeconds' => 'division.seconds|null||{"min":10,"max":900}|',
        ], $this->shown($contest->get('divisions')->get('0')));
        self::assertSame([
            'key' => 'null|null||[]|',
            'division' => 'entry.division|null|required|[]| raw',
            'people' => 'entry.others|entry.people_help||[]|expanded raw',
            'character' => 'entry.character|null|required|{"maxlength":200}|',
            'source' => 'entry.source|entry.source_help|required|{"maxlength":200}|',
            'stageSeconds' => 'entry.seconds|entry.seconds_help|required|{"min":1,"max":900}|',
            'photos' => 'entry.photos|null|required|[]|expanded',
            'minor' => 'entry.minor|null||[]|',
            'guardianConsent' => 'entry.guardian|entry.guardian_help||[]|',
            'file' => 'entry.music|entry.music_replace||{"accept":"audio\\/*"}|',
            'withoutMusic' => 'entry.without_music|null||[]|',
        ], $this->shown(self::factory()->create(EntryType::class, EntryData::blank(), ['is_new' => true, 'people' => $names, 'divisions' => ['solo' => 'Solo'], 'takes_music' => true, 'has_music' => true])));
        $kept = self::factory()->create(EntryType::class, EntryData::blank(), ['people' => $names]);
        self::assertSame('entry.people', $kept->get('people')->getConfig()->getOption('label'));
        self::assertSame(['photos.none', 'photos.contest', 'photos.public'], array_values(array_map(static fn (FormView $choice): mixed => $choice->vars['label'], $kept->createView()->children['photos']->children)));
        self::assertSame(array_fill_keys(array_keys(Site::grid(1)), 'criteria|jury.grid|required|{"min":0,"max":10}|'), array_map(static fn (string $shown): string => (string) preg_replace('/^criteria\.\w+/', 'criteria', $shown), $this->shown(self::factory()->create(ScoreType::class, null, ['criteria' => Jury::criteria()]))));
    }

    /**
     * @param FormInterface<covariant mixed> $form
     *
     * @return array<string, string> label|help|required|attributes|expanded, raw choices
     */
    private function shown(FormInterface $form): array
    {
        $shown = [];

        foreach ($form as $name => $field) {
            $config = $field->getConfig();
            $label = $config->getOption('label');
            $shown[$name] = implode('|', [
                \is_string($label) ? $label : json_encode($label, \JSON_THROW_ON_ERROR),
                json_encode($config->getOption('help'), \JSON_THROW_ON_ERROR) |> (static fn (string $help): string => trim($help, '"')),
                $config->getRequired() ? 'required' : '',
                json_encode($config->getOption('attr'), \JSON_THROW_ON_ERROR),
                (true === $config->getOption('expanded') ? 'expanded' : '').(false === $config->getOption('choice_translation_domain') ? ' raw' : ''),
            ]);
        }

        return $shown;
    }
}
