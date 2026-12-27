<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameShelf\ImportMode;

/**
 * A collection file as the form gives it.
 *
 * @internal
 */
final class ImportData
{
    public ?UploadedFile $file = null;

    public ?IdentifierScheme $database = IdentifierScheme::BoardGameGeek;

    public ?ImportMode $mode = ImportMode::Add;
}
