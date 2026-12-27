<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameShelf\Export\ShelfCsv;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\ImportMode;
use Tilttek\GameShelf\ShelfView;
use Tilttek\GameShelf\Viewer;
use Tilttek\GameShelfBundle\Application\CollectionImports;
use Tilttek\GameShelfBundle\Application\ImportReport;
use Tilttek\GameShelfBundle\Infrastructure\Form\ImportData;
use Tilttek\GameShelfBundle\Infrastructure\Form\ImportType;

/**
 * The files of a shelf: the collection a member brings from elsewhere, and the CSV of what they keep here.
 */
final readonly class FilesController
{
    public const string IMPORT = 'tilttek_game_shelf_import';

    public const string IMPORTED = 'tilttek_game_shelf_imported';

    public const string EXPORT = 'tilttek_game_shelf_export';

    /** Followed by the member, so that another account of the same session never reads it. */
    private const string REPORT = 'tilttek_game_shelf.import.';

    /**
     * @param ?CollectionImports $imports null when the application names no catalogue store to find the games in
     */
    public function __construct(
        private Screens $screens,
        private GameShelves $shelves,
        private ShelfLines $lines,
        private FormFactoryInterface $forms,
        private ?CollectionImports $imports,
    ) {
    }

    public function import(Request $request): Response
    {
        $member = $this->screens->member();
        $imports = $this->imports ?? throw new NotFoundHttpException('No collection is imported here.');
        $data = new ImportData();
        $form = $this->forms->create(ImportType::class, $data);
        $form->handleRequest($request);

        $report = null;

        if ($this->screens->submit($form, static function () use ($member, $data, $imports, &$report): void {
            $contents = $data->file instanceof UploadedFile ? $data->file->getContent() : '';
            $report = $imports->import($member, $contents, $data->database ?? IdentifierScheme::BoardGameGeek, $data->mode ?? ImportMode::Add);
        })) {
            // The report waits in the session, so that the page after a form is never the answer to it.
            $request->getSession()->set(self::REPORT.$member, $report);

            return $this->screens->redirect(self::IMPORTED);
        }

        return $this->screens->render($request, 'import.html.twig', [], $form);
    }

    /**
     * What the last import of the session did.
     */
    public function imported(Request $request): Response
    {
        $report = $request->getSession()->get(self::REPORT.$this->screens->member());

        if (!$report instanceof ImportReport) {
            return $this->screens->redirect($this->imports instanceof CollectionImports ? self::IMPORT : CopiesController::LIST);
        }

        return $this->screens->render($request, 'imported.html.twig', ['report' => $report, 'left_out' => array_values($this->lines->titles($report->refused, true))]);
    }

    /**
     * A part of the shelf as its member keeps it, in CSV.
     */
    public function export(string $part): Response
    {
        $member = $this->screens->member();
        $view = $this->screens->read(fn (): ShelfView => $this->shelves->view($member, Viewer::Owner));
        $csv = new ShelfCsv();
        $contents = match ($part) {
            'copies' => $csv->copies($view),
            'wishlist' => $csv->wishlist($view),
            'notes' => $csv->notes($view),
            default => throw new NotFoundHttpException('No such part of a shelf.'),
        };

        return Screens::private(new Response($contents, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $part.'.csv'),
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }
}
