<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Internal\Guard;

/**
 * A photo of a step. The library keeps where the application stored the image, never the image; who took it, since a
 * shared recipe shows someone's work; and what it shows in words, for whoever cannot see it.
 */
final readonly class Photo
{
    public const int MAX_LOCATION_BYTES = 2_048;

    public const int MAX_CREDIT_BYTES = 200;

    public const int MAX_DESCRIPTION_BYTES = 500;

    public string $credit;

    public string $description;

    /**
     * @param string $location    where the application keeps the image: a key of its storage or an address
     * @param string $credit      who took the photo, or where it comes from
     * @param string $description the text alternative of the image
     */
    public function __construct(
        public string $location,
        string $credit,
        string $description,
    ) {
        Guard::verbatim($location, self::MAX_LOCATION_BYTES, 'The location of a photo');
        $this->credit = Guard::text($credit, self::MAX_CREDIT_BYTES, 'The credit of a photo');
        $this->description = Guard::text($description, self::MAX_DESCRIPTION_BYTES, 'The description of a photo');
    }
}
