<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Form;

use ArrayObject;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validation;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\ImportMode;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Infrastructure\Form\Checks;
use Tilttek\GameShelfBundle\Infrastructure\Form\CopyData;
use Tilttek\GameShelfBundle\Infrastructure\Form\CopyType;
use Tilttek\GameShelfBundle\Infrastructure\Form\ImportData;
use Tilttek\GameShelfBundle\Infrastructure\Form\ImportType;
use Tilttek\GameShelfBundle\Infrastructure\Form\NoteData;
use Tilttek\GameShelfBundle\Infrastructure\Form\NoteType;
use Tilttek\GameShelfBundle\Infrastructure\Form\SharingData;
use Tilttek\GameShelfBundle\Infrastructure\Form\SharingType;
use Tilttek\GameShelfBundle\Infrastructure\Form\WishData;
use Tilttek\GameShelfBundle\Infrastructure\Form\WishType;

#[CoversClass(Checks::class)]
#[CoversClass(CopyData::class)]
#[CoversClass(CopyType::class)]
#[CoversClass(ImportData::class)]
#[CoversClass(ImportType::class)]
#[CoversClass(NoteData::class)]
#[CoversClass(NoteType::class)]
#[CoversClass(SharingData::class)]
#[CoversClass(SharingType::class)]
#[CoversClass(WishData::class)]
#[CoversClass(WishType::class)]
final class FormsTest extends TestCase
{
    private string $file = '';

    #[Override]
    protected function tearDown(): void
    {
        if ('' !== $this->file) {
            unlink($this->file);
        }
    }

    private function forms(): FormFactoryInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new ValidatorExtension(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()))
            ->getFormFactory();
    }

    /**
     * The messages of the form, by field.
     *
     * @template T
     *
     * @param FormInterface<T> $form
     *
     * @return array<string, string>
     */
    private function errors(FormInterface $form): array
    {
        $errors = [];

        foreach ($form->getErrors(true) as $error) {
            self::assertInstanceOf(FormError::class, $error);
            $errors[$error->getOrigin()?->getName() ?? ''] = $error->getMessage();
        }

        return $errors;
    }

    public function testACopyGoesThroughItsForm(): void
    {
        $copy = new Copy('box', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade], 'French', 'Attic', false);
        self::assertEquals($copy, CopyData::of($copy)->copy('box', 'azul'));

        $data = new CopyData();
        self::assertEquals(new Copy('box', 'azul'), $data->copy('box', 'azul'));

        $form = $this->forms()->create(CopyType::class, $data);
        self::assertSame(['statuses', 'edition', 'location', 'bringable', 'key'], array_keys($form->all()));
        $form->submit(['statuses' => ['owned', 'for_trade'], 'edition' => str_repeat('é', 100), 'location' => str_repeat('é', 100), 'key' => 'k']);

        self::assertTrue($form->isValid());
        self::assertEquals([new Copy('box', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade], str_repeat('é', 100), str_repeat('é', 100), false), 'k'], [$data->copy('box', 'azul'), $data->key]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function copies(): iterable
    {
        yield 'no status' => [[], ['statuses' => 'copy.no_status']];
        yield 'owned twice' => [['statuses' => ['owned', 'previously_owned', 'for_trade']], ['statuses' => 'copy.owned_twice']];
        yield 'for trade alone' => [['statuses' => ['for_trade']], ['statuses' => 'copy.trade_not_owned']];
        yield 'for trade, held before' => [['statuses' => ['previously_owned', 'for_trade']], ['statuses' => 'copy.trade_not_owned']];
        yield 'long texts' => [['statuses' => ['preordered'], 'edition' => str_repeat('é', 101), 'location' => str_repeat('é', 101)], [
            'edition' => 'This value is too long. It should have 100 characters or less.',
            'location' => 'This value is too long. It should have 100 characters or less.',
        ]];
        yield 'preordered' => [['statuses' => ['preordered']], []];
        yield 'held before' => [['statuses' => ['previously_owned']], []];
    }

    /**
     * @param array<string, mixed>  $values
     * @param array<string, string> $errors
     */
    #[DataProvider('copies')]
    public function testACopyIsRefusedWithItsReason(array $values, array $errors): void
    {
        $form = $this->forms()->create(CopyType::class, new CopyData());
        $form->submit($values);

        self::assertSame($errors, $this->errors($form));
    }

    public function testARefusalIsSaidInTheDomainOfTheBundle(): void
    {
        $data = new CopyData();
        $data->statuses = [];

        $violation = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()->validate($data)->get(0);

        self::assertSame(['copy.no_status', 'statuses'], [$violation->getMessage(), $violation->getPropertyPath()]);
        self::assertSame('tilttek_game_shelf', Checks::DOMAIN);
    }

    public function testAWishGoesThroughItsForm(): void
    {
        $wish = new Wish('azul', [WishKind::WantToBuy, WishKind::WantToPlay], WishLevel::LoveToHave);
        self::assertEquals($wish, WishData::of($wish)->wish('azul'));

        $data = new WishData();
        self::assertEquals(new Wish('azul'), $data->wish('azul'));
        $form = $this->forms()->create(WishType::class, $data);
        $form->submit(['kinds' => ['want_in_trade'], 'level' => '5']);
        self::assertSame([], $this->errors($form));
        self::assertEquals(new Wish('azul', [WishKind::WantInTrade], WishLevel::DontBuy), $data->wish('azul'));

        $form = $this->forms()->create(WishType::class, new WishData());
        $form->submit(['level' => '1']);
        self::assertSame(['kinds' => 'wish.no_kind'], $this->errors($form));
    }

    public function testANoteGoesThroughItsForm(): void
    {
        $note = new Note('azul', 8, "Great\nwith four", ['family', 'two words'], 3);
        $data = NoteData::of($note);
        self::assertSame('family; two words', $data->tags);
        self::assertEquals($note, $data->note('azul'));
        self::assertNull(NoteData::of(new Note('azul', 8))->tags);
        self::assertTrue(new NoteData()->note('azul')->isEmpty());

        $data->plays = null;
        self::assertSame(0, $data->note('azul')->plays);

        $data = new NoteData();
        $form = $this->forms()->create(NoteType::class, $data);
        self::assertSame(['rating', 'plays', 'tags', 'comment'], array_keys($form->all()));
        $tags = [' family ', '', 'family', ...array_map(static fn (int $number): string => str_repeat('é', 38).$number, range(10, 28))];
        $form->submit(['rating' => '10', 'plays' => '1000000', 'tags' => implode(';', $tags), 'comment' => str_repeat("é\r\n", 1000)]);

        self::assertSame([], $this->errors($form));
        $kept = $data->note('azul');
        self::assertSame([10, 1_000_000, 20, 'family', 2000], [$kept->rating, $kept->plays, \count($kept->tags), $kept->tags[0], mb_strlen((string) $kept->comment, 'UTF-8') + 1]);
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function notes(): iterable
    {
        yield 'below' => [['rating' => '0', 'plays' => '-1'], ['rating' => 'This value should be between 1 and 10.', 'plays' => 'This value should be between 0 and 1000000.']];
        yield 'above' => [['rating' => '11', 'plays' => '1000001'], ['rating' => 'This value should be between 1 and 10.', 'plays' => 'This value should be between 0 and 1000000.']];
        yield 'no number' => [['rating' => 'ten'], ['rating' => 'Please enter an integer.']];
        yield 'a tag too many' => [['tags' => implode(';', range(1, 21))], ['tags' => 'note.too_many_tags']];
        yield 'a long tag' => [['tags' => 'a;'.str_repeat('é', 41)], ['tags' => 'note.long_tag']];
        yield 'tags much too long' => [['tags' => str_repeat('a;', 421)], ['tags' => 'This value is too long. It should have 840 characters or less.']];
        yield 'a long comment' => [['comment' => str_repeat('é', 2001)], ['comment' => 'This value is too long. It should have 2000 characters or less.']];
        yield 'the least' => [['rating' => '1', 'plays' => '0'], []];
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    #[DataProvider('notes')]
    public function testANoteIsRefusedWithItsReason(array $values, array $errors): void
    {
        $form = $this->forms()->create(NoteType::class, new NoteData());
        $form->submit($values);

        self::assertSame($errors, $this->errors($form));
    }

    public function testTheSharingStartsPrivate(): void
    {
        $data = new SharingData();
        self::assertSame([Visibility::Private, Visibility::Private, false], [$data->shelf, $data->wishlist, $data->nights]);

        $form = $this->forms()->create(SharingType::class, $data);
        self::assertSame(['shelf', 'wishlist', 'nights'], array_keys($form->all()));
        $form->submit(['shelf' => 'members', 'wishlist' => 'public', 'nights' => '1']);
        self::assertSame([[], Visibility::Members, Visibility::Public, true], [$this->errors($form), $data->shelf, $data->wishlist, $data->nights]);

        $form = $this->forms()->create(SharingType::class, new SharingData());
        $form->submit(['shelf' => 'everyone']);
        self::assertSame(['shelf', 'wishlist'], array_keys($this->errors($form)));
    }

    public function testAFileComesWithItsDatabaseAndItsMode(): void
    {
        $data = new ImportData();
        self::assertSame([IdentifierScheme::BoardGameGeek, ImportMode::Add], [$data->database, $data->mode]);

        $form = $this->forms()->create(ImportType::class, $data);
        $form->submit(['file' => $this->upload(2_097_152), 'database' => 'rpggeek', 'mode' => 'synchronize']);
        self::assertSame([[], IdentifierScheme::RpgGeek, ImportMode::Synchronize], [$this->errors($form), $data->database, $data->mode]);
        self::assertInstanceOf(UploadedFile::class, $data->file);

        foreach ([['file' => null, 'mode' => 'add'], ['file' => $this->upload(2_097_153), 'database' => 'wikidata']] as $values) {
            $form = $this->forms()->create(ImportType::class, new ImportData());
            $form->submit($values);
            $errors = array_keys($this->errors($form));
            sort($errors);
            self::assertSame(isset($values['mode']) ? ['database', 'file'] : ['database', 'file', 'mode'], $errors);
        }
    }

    private function upload(int $bytes): UploadedFile
    {
        $this->file = '' === $this->file ? (string) tempnam(sys_get_temp_dir(), 'shelf') : $this->file;
        file_put_contents($this->file, str_repeat('a', $bytes));

        return new UploadedFile($this->file, 'collection.csv', test: true);
    }

    /**
     * The words, the bounds the browser is told and the token of each form.
     */
    public function testEachFormSaysItsWordsAndItsToken(): void
    {
        $expected = [
            CopyType::class => ['copy', new CopyData(), ['statuses' => 'copy.statuses', 'edition' => 'copy.edition', 'location' => 'copy.location', 'bringable' => 'copy.bringable'], ['edition' => ['maxlength' => 100], 'location' => ['maxlength' => 100]]],
            WishType::class => ['wish', new WishData(), ['kinds' => 'wish.kinds', 'level' => 'wish.level'], []],
            NoteType::class => ['note', new NoteData(), ['rating' => 'note.rating', 'plays' => 'note.plays', 'tags' => 'note.tags', 'comment' => 'note.comment'], ['rating' => ['min' => 1, 'max' => 10], 'plays' => ['min' => 0, 'max' => 1_000_000], 'tags' => ['maxlength' => 840], 'comment' => ['maxlength' => 2000, 'rows' => 6]]],
            SharingType::class => ['sharing', new SharingData(), ['shelf' => 'sharing.shelf', 'wishlist' => 'sharing.wishlist', 'nights' => 'sharing.nights'], []],
            ImportType::class => ['import', new ImportData(), ['file' => 'import.file', 'database' => 'import.database', 'mode' => 'import.mode'], ['file' => ['accept' => '.csv,text/csv']]],
        ];
        $asked = new ArrayObject();
        $tokens = self::createStub(CsrfTokenManagerInterface::class);
        $tokens->method('getToken')->willReturnCallback(static function (string $id) use ($asked): CsrfToken {
            $asked->append($id);

            return new CsrfToken($id, 'token');
        });
        $forms = Forms::createFormFactoryBuilder()->addExtension(new CsrfExtension($tokens))->addExtension(new ValidatorExtension(Validation::createValidator()))->getFormFactory();

        foreach ($expected as $type => [$name, $data, $labels, $attributes]) {
            $asked->exchangeArray([]);
            $view = $forms->create($type, $data)->createView();
            self::assertSame(['tilttek_game_shelf_'.$name], $asked->getArrayCopy());
            self::assertSame('tilttek_game_shelf', $view->vars['translation_domain']);

            foreach ($labels as $field => $label) {
                self::assertSame([$label, $attributes[$field] ?? []], [$view[$field]->vars['label'], $view[$field]->vars['attr']], $field);
            }
        }

        // Without data, each form makes its own.
        self::assertSame(
            [CopyData::class, WishData::class, NoteData::class, SharingData::class, ImportData::class],
            array_map(static fn (string $type): ?string => $forms->create($type)->getConfig()->getDataClass(), array_keys($expected)),
        );

        $wish = $forms->create(WishType::class, new WishData())->createView();
        $levels = $wish['level']->vars['choices'];
        self::assertIsArray($levels);
        self::assertInstanceOf(ChoiceView::class, $levels[0]);
        self::assertSame(['level.none', 'level.1', 'kind.want_to_play'], [$wish['level']->vars['placeholder'], $levels[0]->label, $wish['kinds'][3]->vars['label']]);
        self::assertSame('status.for_trade', $forms->create(CopyType::class, new CopyData())->createView()['statuses'][3]->vars['label']);
        self::assertSame('visibility.members', $forms->create(SharingType::class, new SharingData())->createView()['shelf'][1]->vars['label']);
        $import = $forms->create(ImportType::class, new ImportData())->createView();
        self::assertSame([['import.boardgamegeek', 'import.rpggeek'], ['import.add', 'import.synchronize']], array_map(static fn (string $field): array => array_map(static fn (int $index): mixed => $import[$field][$index]->vars['label'], [0, 1]), ['database', 'mode']));

        foreach ([CopyType::class => ['edition', 'location', 'bringable'], NoteType::class => ['rating', 'plays', 'tags', 'comment'], WishType::class => ['level'], SharingType::class => ['nights']] as $type => $fields) {
            foreach ($fields as $field) {
                self::assertFalse($forms->create($type)->get($field)->isRequired(), $field);
            }
        }
    }

    public function testDataInItsBoundsIsRefusedNothing(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::never())->method('buildViolation');

        CopyData::of(new Copy('box', 'azul'))->validate($context);
        WishData::of(new Wish('azul'))->validate($context);
        NoteData::of(new Note('azul', 8))->validate($context);
    }
}
