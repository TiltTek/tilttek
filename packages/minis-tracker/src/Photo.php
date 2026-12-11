<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker;

use DateTimeImmutable;
use Tilttek\MinisTracker\Internal\Guard;

/**
 * A photo of a miniature at one of its stages. The library keeps where the application stored the image, never the
 * image, and who took it: a photo shared with the collection always says whose work it shows.
 */
final readonly class Photo
{
    public const int MAX_LOCATION_BYTES = 2_048;

    public const int MAX_CREDIT_BYTES = 200;

    /**
     * @param string $location where the application keeps the image: a key of its storage or an address
     * @param string $credit   who took the photo, or where it comes from
     */
    public function __construct(
        public string $id,
        public string $miniature,
        public Stage $stage,
        public string $location,
        public string $credit,
        public DateTimeImmutable $takenOn,
    ) {
        Guard::identifier($id, 'a photo');
        Guard::identifier($miniature, 'a miniature');
        Guard::text($location, self::MAX_LOCATION_BYTES, 'The location of a photo');
        Guard::text($credit, self::MAX_CREDIT_BYTES, 'The credit of a photo');
    }
}
